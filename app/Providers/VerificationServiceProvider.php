<?php

namespace App\Providers;

use App\Contracts\FaceMatcher;
use App\Contracts\FirebaseTokenVerifier;
use App\Contracts\OcrEngine;
use App\Contracts\OcrTextExtractor;
use App\Contracts\QrReader;
use App\Contracts\Transcriber;
use App\Contracts\VerificamexClient;
use App\Services\Firebase\FakeFirebaseTokenVerifier;
use App\Services\Firebase\KreaitFirebaseTokenVerifier;
use App\Services\FaceMatch\FakeFaceMatcher;
use App\Services\FaceMatch\HttpFaceMatcher;
use App\Services\Ocr\DocumentOcrEngine;
use App\Services\Ocr\FakeOcrEngine;
use App\Services\Ocr\IneParser;
use App\Services\Ocr\TesseractTextExtractor;
use App\Services\Ocr\TextractTextExtractor;
use App\Services\Qr\FakeQrReader;
use App\Services\Qr\IneQrParser;
use App\Services\Qr\PhpQrReader;
use App\Services\Transcription\AwsTranscribeTranscriber;
use App\Services\Transcription\FakeTranscriber;
use App\Services\Transcription\WhisperTranscriber;
use App\Services\Verificamex\FakeVerificamexClient;
use App\Services\Verificamex\HttpVerificamexClient;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the swappable gateway drivers (Verificamex, OCR, face match) from
 * config, so switching from the fakes to the real implementations is a
 * one-line change in .env. Register in bootstrap/providers.php.
 */
class VerificationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(VerificamexClient::class, function () {
            $config = config('verification.verificamex');

            return match ($config['driver'] ?? 'fake') {
                'http' => new HttpVerificamexClient(
                    baseUrl: (string) ($config['base_url'] ?? ''),
                    token: (string) ($config['api_key'] ?? ''),
                ),
                default => new FakeVerificamexClient(
                    defaultScenario: (string) ($config['fake_scenario'] ?? 'approve'),
                ),
            };
        });

        $this->app->singleton(FaceMatcher::class, function () {
            $config = config('verification.face_match');
            $threshold = (float) ($config['threshold'] ?? 0.80);

            return match ($config['driver'] ?? 'fake') {
                'http' => new HttpFaceMatcher(
                    baseUrl: (string) ($config['url'] ?? ''),
                    threshold: $threshold,
                    token: $config['token'] ?? null,
                ),
                default => new FakeFaceMatcher(
                    scenario: (string) ($config['fake_scenario'] ?? 'approve'),
                    threshold: $threshold,
                ),
            };
        });

        $this->app->singleton(OcrEngine::class, function ($app) {
            $config = config('verification.ocr');

            return match ($config['driver'] ?? 'fake') {
                'document' => new DocumentOcrEngine(
                    extractor: $app->make(OcrTextExtractor::class),
                    parser: new IneParser(defaultModel: (string) ($config['default_model'] ?? 'E')),
                ),
                default => new FakeOcrEngine(
                    unreadable: (bool) ($config['fake_unreadable'] ?? false),
                ),
            };
        });

        $this->app->singleton(QrReader::class, function () {
            $config = config('verification.qr');
            $parser = new IneQrParser();

            return match ($config['driver'] ?? 'fake') {
                'php' => new PhpQrReader(parser: $parser),
                default => new FakeQrReader(
                    parser: $parser,
                    scenario: (string) ($config['fake_scenario'] ?? 'present'),
                ),
            };
        });

        $this->app->singleton(Transcriber::class, function () {
            $config = config('verification.transcription');

            return match ($config['driver'] ?? 'fake') {
                'whisper' => new WhisperTranscriber(
                    baseUrl: (string) ($config['url'] ?? ''),
                    token: $config['token'] ?? null,
                ),
                'aws' => new AwsTranscribeTranscriber(
                    region: (string) ($config['aws']['region'] ?? 'us-east-1'),
                    bucket: (string) ($config['aws']['bucket'] ?? ''),
                    prefix: (string) ($config['aws']['prefix'] ?? 'transcribe-tmp'),
                    key: env('AWS_ACCESS_KEY_ID'),
                    secret: env('AWS_SECRET_ACCESS_KEY'),
                ),
                default => new FakeTranscriber(
                    text: (string) ($config['fake_text'] ?? ''),
                ),
            };
        });

        $this->app->singleton(FirebaseTokenVerifier::class, function ($app) {
            return match (config('verification.admin.firebase_driver', 'fake')) {
                // Requires kreait/laravel-firebase, which binds this contract.
                'kreait' => new KreaitFirebaseTokenVerifier(
                    $app->make(\Kreait\Firebase\Contract\Auth::class),
                ),
                default => new FakeFirebaseTokenVerifier(),
            };
        });

        $this->app->singleton(OcrTextExtractor::class, function () {
            $config = config('verification.ocr');

            return match ($config['text_driver'] ?? 'textract') {
                'tesseract' => new TesseractTextExtractor(
                    lang: (string) ($config['tesseract_lang'] ?? 'spa'),
                    binary: (string) ($config['tesseract_binary'] ?? 'tesseract'),
                ),
                default => new TextractTextExtractor(
                    region: (string) ($config['textract_region'] ?? env('AWS_DEFAULT_REGION', 'us-east-1')),
                ),
            };
        });
    }
}
