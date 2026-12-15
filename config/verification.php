<?php

return [

    'session' => [
        // How long a created session stays usable before expiring.
        'ttl_minutes' => (int) env('VERIFICATION_SESSION_TTL', 60),
    ],

    'media' => [
        // Disk for captured selfie/INE/video. Use an encrypted S3 bucket in
        // production; 'local' is fine for development.
        'disk' => env('VERIFICATION_MEDIA_DISK', 'local'),
    ],

    // Verificamex — INE nominal-list validation only.
    'verificamex' => [
        'driver' => env('VERIFICAMEX_DRIVER', 'fake'), // fake | http
        'base_url' => env('VERIFICAMEX_BASE_URL', 'https://api.verificamex.com'),
        'api_key' => env('VERIFICAMEX_API_KEY', ''), // Bearer token
        // Scenario for the fake driver: approve | reject_ine
        'fake_scenario' => env('VERIFICAMEX_FAKE_SCENARIO', 'approve'),
    ],

    'ocr' => [
        // 'fake' (deterministic) or 'document' (real OCR + INE parser).
        'driver' => env('OCR_DRIVER', 'fake'),
        'fake_unreadable' => (bool) env('OCR_FAKE_UNREADABLE', false),

        // Text-extraction backend for the 'document' driver.
        'text_driver' => env('OCR_TEXT_DRIVER', 'textract'), // textract | tesseract
        'textract_region' => env('OCR_TEXTRACT_REGION', env('AWS_DEFAULT_REGION', 'us-east-1')),
        'tesseract_lang' => env('OCR_TESSERACT_LANG', 'spa'),
        'tesseract_binary' => env('OCR_TESSERACT_BINARY', 'tesseract'),

        // Default INE card model hint (C–H) when it can't be detected.
        'default_model' => env('OCR_DEFAULT_MODEL', 'E'),
    ],

    // Selfie↔INE face match — our own component (Python sidecar).
    'face_match' => [
        'driver' => env('FACE_MATCH_DRIVER', 'fake'), // fake | http
        'url' => env('FACE_MATCH_URL', 'http://localhost:8000'),
        'token' => env('FACE_MATCH_TOKEN'), // optional shared secret
        // Minimum SFace cosine similarity to count as a match. 0.363 is
        // SFace's standard threshold; selfie-vs-printed-INE is a harder
        // domain, so tune this on real pairs.
        'threshold' => (float) env('FACE_MATCH_THRESHOLD', 0.363),
        // Scores within this band below the threshold route to manual review.
        'review_band' => (float) env('FACE_MATCH_REVIEW_BAND', 0.05),
        // Scenario for the fake matcher: approve | reject_face | review
        'fake_scenario' => env('FACE_MATCH_FAKE_SCENARIO', 'approve'),
    ],

    'retention' => [
        // Days to keep captured media before the purge job deletes it.
        'media_days' => (int) env('VERIFICATION_RETENTION_DAYS', 90),
    ],

    // Admin dashboard (Firebase auth).
    'admin' => [
        'firebase_driver' => env('FIREBASE_DRIVER', 'fake'), // fake | kreait
        // Comma-separated allowlist of operator emails; empty = allow any (dev).
        'allowed_emails' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('ADMIN_ALLOWED_EMAILS', ''))
        ))),
        // Public Firebase web config for the login page's JS SDK.
        'web' => [
            'apiKey' => env('FIREBASE_WEB_API_KEY'),
            'authDomain' => env('FIREBASE_WEB_AUTH_DOMAIN'),
            'projectId' => env('FIREBASE_WEB_PROJECT_ID'),
        ],
    ],

];
