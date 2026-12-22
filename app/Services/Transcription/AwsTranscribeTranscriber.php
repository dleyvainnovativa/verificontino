<?php

namespace App\Services\Transcription;

use App\Contracts\Transcriber;
use App\DataObjects\TranscriptionResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Managed transcription via Amazon Transcribe. Batch jobs read audio from S3,
 * so this uploads the media to a temp S3 key, starts a job, polls to
 * completion, reads the transcript, then cleans up.
 *
 * Requires the AWS SDK:  composer require aws/aws-sdk-php
 * Enable with:           TRANSCRIBE_DRIVER=aws
 *
 * NOTE: webm is a supported Transcribe media format, so the liveness recording
 * is sent as-is. Transcribe has no es-MX code; es-MX is mapped to es-US (Latin
 * American Spanish). This driver blocks while polling — fine inside the queued
 * pipeline job. Needs a real-account pass to confirm; it's guarded and only
 * runs when explicitly selected.
 */
class AwsTranscribeTranscriber implements Transcriber
{
    public function __construct(
        private readonly string $region,
        private readonly string $bucket,
        private readonly string $prefix = 'transcribe-tmp',
        private readonly int $timeoutSeconds = 120,
        private readonly int $pollSeconds = 3,
        private readonly ?string $key = null,
        private readonly ?string $secret = null,
    ) {
        if (! class_exists(\Aws\TranscribeService\TranscribeServiceClient::class)) {
            throw new RuntimeException(
                'AWS SDK not installed. Run "composer require aws/aws-sdk-php", or use TRANSCRIBE_DRIVER=fake.'
            );
        }
        if ($this->bucket === '') {
            throw new RuntimeException('Transcribe needs a scratch S3 bucket. Set TRANSCRIBE_S3_BUCKET.');
        }
    }

    public function transcribe(string $mediaPath, string $languageCode = 'es-MX'): TranscriptionResult
    {
        $credentials = ($this->key && $this->secret)
            ? ['key' => $this->key, 'secret' => $this->secret]
            : null;

        $common = array_filter([
            'region' => $this->region,
            'version' => 'latest',
            'credentials' => $credentials,
        ], fn ($v) => $v !== null);

        $s3 = new \Aws\S3\S3Client($common);
        $transcribe = new \Aws\TranscribeService\TranscribeServiceClient($common);

        $job = 'vg-'.Str::uuid()->toString();
        $objectKey = trim($this->prefix, '/')."/{$job}.webm";

        $s3->putObject([
            'Bucket' => $this->bucket,
            'Key' => $objectKey,
            'Body' => fopen($mediaPath, 'rb'),
        ]);

        try {
            $transcribe->startTranscriptionJob([
                'TranscriptionJobName' => $job,
                'LanguageCode' => $this->mapLanguage($languageCode),
                'MediaFormat' => 'webm',
                'Media' => ['MediaFileUri' => "s3://{$this->bucket}/{$objectKey}"],
            ]);

            $result = $this->waitForJob($transcribe, $job);
        } finally {
            $this->cleanup($s3, $transcribe, $this->bucket, $objectKey, $job);
        }

        return $result;
    }

    private function waitForJob($transcribe, string $job): TranscriptionResult
    {
        $deadline = time() + $this->timeoutSeconds;

        while (time() < $deadline) {
            $status = $transcribe->getTranscriptionJob(['TranscriptionJobName' => $job]);
            $info = $status['TranscriptionJob'] ?? [];
            $state = $info['TranscriptionJobStatus'] ?? '';

            if ($state === 'COMPLETED') {
                $uri = $info['Transcript']['TranscriptFileUri'] ?? null;

                return $uri ? $this->fetchTranscript($uri) : TranscriptionResult::empty();
            }

            if ($state === 'FAILED') {
                throw new RuntimeException('Transcribe job failed: '.($info['FailureReason'] ?? 'unknown'));
            }

            sleep($this->pollSeconds);
        }

        throw new RuntimeException("Transcribe job {$job} timed out after {$this->timeoutSeconds}s");
    }

    private function fetchTranscript(string $uri): TranscriptionResult
    {
        $body = Http::timeout(30)->get($uri)->json();

        $text = $body['results']['transcripts'][0]['transcript'] ?? null;

        // Average item confidence, when present.
        $items = $body['results']['items'] ?? [];
        $scores = [];
        foreach ($items as $item) {
            $c = $item['alternatives'][0]['confidence'] ?? null;
            if ($c !== null && $c !== '') {
                $scores[] = (float) $c;
            }
        }
        $confidence = $scores ? array_sum($scores) / count($scores) : null;

        return new TranscriptionResult(text: $text, confidence: $confidence, raw: ['source' => 'aws']);
    }

    private function cleanup($s3, $transcribe, string $bucket, string $key, string $job): void
    {
        try { $s3->deleteObject(['Bucket' => $bucket, 'Key' => $key]); } catch (Throwable) { /* best effort */ }
        try { $transcribe->deleteTranscriptionJob(['TranscriptionJobName' => $job]); } catch (Throwable) { /* best effort */ }
    }

    private function mapLanguage(string $code): string
    {
        // Transcribe has no es-MX; es-US covers Latin American Spanish.
        return str_starts_with(strtolower($code), 'es') ? 'es-US' : $code;
    }
}
