<?php

namespace App\Services\Ocr;

use App\Contracts\OcrTextExtractor;
use Aws\Textract\TextractClient;

/**
 * AWS Textract text extraction (DetectDocumentText). Recommended on AWS —
 * no OCR binary to manage. Credentials come from the default AWS provider
 * chain (IAM role / env), so none are stored here.
 *
 *   composer require aws/aws-sdk-php
 *   OCR_DRIVER=document  OCR_TEXT_DRIVER=textract  AWS_DEFAULT_REGION=us-east-1
 */
class TextractTextExtractor implements OcrTextExtractor
{
    private TextractClient $client;

    public function __construct(string $region)
    {
        $this->client = new TextractClient([
            'region' => $region,
            'version' => 'latest',
        ]);
    }

    public function lines(string $imagePath): array
    {
        $result = $this->client->detectDocumentText([
            'Document' => ['Bytes' => file_get_contents($imagePath)],
        ]);

        $lines = [];
        foreach ($result->get('Blocks') ?? [] as $block) {
            if (($block['BlockType'] ?? null) === 'LINE' && isset($block['Text'])) {
                $lines[] = $block['Text'];
            }
        }

        return $lines;
    }
}
