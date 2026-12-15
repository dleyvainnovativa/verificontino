<?php

namespace App\Services\FaceMatch;

use App\Contracts\FaceMatcher;
use App\DataObjects\FaceMatchResult;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Calls the Python face-matching sidecar (YuNet detection + SFace embedding).
 *
 *   POST {base}/match   (multipart: selfie, ine_photo)
 *   → { "score": 0.0-1.0, "selfie_face": bool, "ine_face": bool }
 *
 * `score` is cosine similarity mapped to [0, 1]. If a face isn't found in
 * either image the service reports it and we treat the match as failed.
 *
 * Switch to this driver with FACE_MATCH_DRIVER=http.
 */
class HttpFaceMatcher implements FaceMatcher
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly float $threshold = 0.80,
        private readonly int $timeout = 30,
        private readonly ?string $token = null,
    ) {
        if ($this->baseUrl === '') {
            throw new RuntimeException(
                'Face-match service URL is not set. Set FACE_MATCH_URL, or use FACE_MATCH_DRIVER=fake.'
            );
        }
    }

    public function match(string $selfiePath, string $inePhotoPath): FaceMatchResult
    {
        $request = Http::baseUrl($this->baseUrl)->timeout($this->timeout)->acceptJson();

        if ($this->token) {
            $request = $request->withToken($this->token);
        }

        $response = $request
            ->attach('selfie', (string) file_get_contents($selfiePath), 'selfie.jpg')
            ->attach('ine_photo', (string) file_get_contents($inePhotoPath), 'ine.jpg')
            ->post('/match');

        if ($response->failed()) {
            throw new RuntimeException(
                "Face-match service failed with HTTP {$response->status()}: ".$response->body()
            );
        }

        $body = $response->json();

        // No face detected in one of the images → not a match.
        if (! ($body['selfie_face'] ?? false) || ! ($body['ine_face'] ?? false)) {
            return new FaceMatchResult(
                matched: false,
                score: 0.0,
                threshold: $this->threshold,
                raw: array_merge($body, ['reason' => 'no_face_detected']),
            );
        }

        return FaceMatchResult::fromArray(
            ['score' => $body['score'] ?? 0.0, 'raw' => $body],
            $this->threshold,
        );
    }
}
