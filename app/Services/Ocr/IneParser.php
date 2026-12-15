<?php

namespace App\Services\Ocr;

use App\DataObjects\IneFields;

/**
 * Turns raw OCR lines from the front and back of an INE into structured
 * fields. Priority is the three fields the Verificamex nominal-list endpoint
 * needs: cic, id_citizen (citizen identifier) and model.
 *
 * Identifier shapes (per the INE / electoral registry):
 *   - CIC            9 digits
 *   - OCR            13 digits
 *   - clave elector  18 alphanumeric
 *   - CURP           18 alphanumeric (strict pattern)
 *
 * Extraction order: explicit labels first (CIC/CID/OCR), then pattern scan,
 * then the MRZ block on the back. The CIC-vs-CID assignment and the model
 * detection should be validated against real samples per card model (C–H);
 * `model` defaults to the configured value.
 */
class IneParser
{
    private const CURP = '/\b([A-Z][AEIOUX][A-Z]{2}\d{6}[HM][A-Z]{5}[A-Z0-9]\d)\b/';
    private const CLAVE_ELECTOR = '/\b([A-Z]{6}\d{8}[HM]\d{3})\b/';

    public function __construct(
        private readonly string $defaultModel = 'E',
    ) {
    }

    /**
     * @param array<int, string> $frontLines
     * @param array<int, string> $backLines
     */
    public function parse(array $frontLines, array $backLines, ?string $model = null): IneFields
    {
        $front = $this->normalize($frontLines);
        $back = $this->normalize($backLines);
        $all = $front."\n".$back;

        $mrz = $this->mrzLines($backLines);

        $cic = $this->labeled($back, 'CIC', 9) ?? $this->nthDigits($back, 9, 0);
        $idCitizen = $this->labeled($back, 'CID', 8, 10)
            ?? $this->labeled($back, 'IDMEX', 8, 10)
            ?? $this->nthDigits($back, 9, 1); // second 9-digit run, distinct from CIC

        return new IneFields(
            fullName: $this->fullName($frontLines, $mrz),
            curp: $this->first(self::CURP, $all),
            claveElector: $this->first(self::CLAVE_ELECTOR, $all),
            cic: $cic,
            idCitizen: $idCitizen,
            model: $model ?: $this->defaultModel,
            ocrCode: $this->labeled($back, 'OCR', 13) ?? $this->first('/\b(\d{13})\b/', $back),
            emissionNumber: $this->labeled($all, 'EMISION', 1, 2),
            registrationYear: $this->first('/(?:REGISTRO|A[NÑ]O DE REGISTRO)\D{0,10}(\d{4})/', $all),
            validUntil: $this->first('/VIGENCIA\D{0,10}(\d{4})/', $all),
            raw: [
                'front_lines' => $frontLines,
                'back_lines' => $backLines,
                'mrz' => $mrz,
            ],
        );
    }

    /** Uppercased, whitespace-collapsed join of the lines. */
    private function normalize(array $lines): string
    {
        return mb_strtoupper(implode("\n", array_map('trim', $lines)));
    }

    /** First capture group of a pattern, or null. */
    private function first(string $pattern, string $text): ?string
    {
        return preg_match($pattern, $text, $m) ? $m[1] : null;
    }

    /**
     * A number of `min`..`max` digits that appears right after a label.
     * `$max` defaults to `$min` (exact length).
     */
    private function labeled(string $text, string $label, int $min, ?int $max = null): ?string
    {
        $max ??= $min;
        $pattern = '/'.preg_quote($label, '/').'\D{0,8}(\d{'.$min.','.$max.'})/';

        return $this->first($pattern, $text);
    }

    /** The nth (0-based) run of exactly `$len` digits found in the text. */
    private function nthDigits(string $text, int $len, int $n): ?string
    {
        if (! preg_match_all('/\b(\d{'.$len.'})\b/', $text, $m)) {
            return null;
        }

        $unique = array_values(array_unique($m[1]));

        return $unique[$n] ?? null;
    }

    /**
     * The three MRZ lines from the back (ICAO TD1-style, each ~30 chars of
     * A–Z, digits and `<`). Kept raw for audit and name fallback.
     *
     * @param array<int, string> $backLines
     * @return array<int, string>
     */
    private function mrzLines(array $backLines): array
    {
        $mrz = [];
        foreach ($backLines as $line) {
            $clean = strtoupper(preg_replace('/\s+/', '', $line));
            if (preg_match('/^[A-Z0-9<]{24,34}$/', $clean)) {
                $mrz[] = $clean;
            }
        }

        return $mrz;
    }

    /**
     * Full name from the "NOMBRE" block on the front, falling back to the
     * MRZ surname/given-name line (SURNAMES<<GIVEN NAMES).
     *
     * @param array<int, string> $frontLines
     * @param array<int, string> $mrz
     */
    private function fullName(array $frontLines, array $mrz): ?string
    {
        $stop = '/\d|CURP|CLAVE|SEXO|DOMICILIO|FECHA|NACIMIENTO|VIGENCIA|SECCI|ESTADO|MUNICIPIO|LOCALIDAD|EMISI|REGISTRO/i';

        foreach ($frontLines as $i => $line) {
            if (preg_match('/NOMBRE/i', $line)) {
                $parts = [];
                foreach (array_slice($frontLines, $i + 1, 4) as $candidate) {
                    $candidate = trim($candidate);
                    if ($candidate === '' || preg_match($stop, $candidate)) {
                        break;
                    }
                    $parts[] = $candidate;
                }
                if ($parts) {
                    return trim(implode(' ', $parts));
                }
            }
        }

        foreach ($mrz as $line) {
            if (str_contains($line, '<<')) {
                $name = str_replace('<', ' ', $line);

                return trim(preg_replace('/\s+/', ' ', $name)) ?: null;
            }
        }

        return null;
    }
}
