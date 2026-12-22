<?php

namespace App\Services\Transcription;

/**
 * Generates and checks the spoken liveness phrase.
 *
 * A random per-session phrase is what makes the spoken challenge actually
 * anti-spoofing: a fixed phrase could be pre-recorded, a random one can't.
 * The phrase carries a 4-digit code; validation keys off those digits because
 * digits transcribe reliably in es-MX whether the user says "cuatro siete…"
 * or the ASR writes "47…".
 */
class PhraseChallenge
{
    private const DIGIT_WORDS = [
        'cero' => '0', 'uno' => '1', 'dos' => '2', 'tres' => '3', 'cuatro' => '4',
        'cinco' => '5', 'seis' => '6', 'siete' => '7', 'ocho' => '8', 'nueve' => '9',
    ];

    /**
     * @return array{code: string, text: string}
     */
    public function generate(): array
    {
        $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $spoken = implode(' ', str_split($code));

        return [
            'code' => $code,
            'text' => "Confirmo mi identidad con el código {$spoken}",
        ];
    }

    /**
     * True when the transcript contains the challenge's digit code (spoken as
     * words or written as digits). Null/empty transcript or missing code → false.
     *
     * @param array{code?: ?string} $challenge
     */
    public function matches(array $challenge, ?string $transcript): bool
    {
        $code = $challenge['code'] ?? '';
        if ($code === '' || $transcript === null || trim($transcript) === '') {
            return false;
        }

        return str_contains($this->toDigits($transcript), $code);
    }

    /** Lower-case, map spoken number words to digits, strip everything else. */
    private function toDigits(string $text): string
    {
        $text = mb_strtolower($text);
        $text = strtr($text, self::DIGIT_WORDS);

        return preg_replace('/\D+/', '', $text) ?? '';
    }
}
