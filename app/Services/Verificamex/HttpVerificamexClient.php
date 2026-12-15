<?php

namespace App\Services\Verificamex;

use App\Contracts\VerificamexClient;
use App\DataObjects\IneFields;
use App\DataObjects\IneValidationResult;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Real Verificamex nominal-list (lista nominal) validation.
 *
 *   POST {base}/identity/v1/scraping/ine
 *   Authorization: Bearer {token}
 *   Accept: application/json
 *   body: { cic, id_citizen, model }   (model: "E" | "D", from the MRZ)
 *
 * We read the `data.ineNominalList.status` boolean. Verificamex's response
 * also carries OCR and face-comparison blocks, but we ignore them — the
 * gateway does its own OCR and face match.
 *
 * Switch to this driver with VERIFICAMEX_DRIVER=http.
 */
class HttpVerificamexClient implements VerificamexClient
{
    private const ENDPOINT = '/identity/v1/scraping/ine';

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $token,
        private readonly int $timeout = 30,
    ) {
        if ($this->baseUrl === '' || $this->token === '') {
            throw new RuntimeException(
                'Verificamex is not configured. Set VERIFICAMEX_BASE_URL and VERIFICAMEX_API_KEY, '
                .'or use VERIFICAMEX_DRIVER=fake while building.'
            );
        }
    }

    public function validateIne(IneFields $fields): IneValidationResult
    {
        $response = Http::baseUrl($this->baseUrl)
            ->timeout($this->timeout)
            ->withToken($this->token)
            ->acceptJson()
            ->post(self::ENDPOINT, [
                'cic' => $fields->cic,
                'id_citizen' => $fields->idCitizen,
                'model' => $fields->model ?: 'E',
            ]);

        // Surface validation (422) and auth errors to the caller/queue.
        if ($response->failed()) {
            throw new RuntimeException(
                "Verificamex nominal-list validation failed with HTTP {$response->status()}: "
                .$response->body()
            );
        }

        $data = $response->json('data') ?? [];
        $nominal = $data['ineNominalList'] ?? [];
        $onList = (bool) ($nominal['status'] ?? false);

        return new IneValidationResult(
            valid: $onList,
            status: $onList ? 'in_nominal_list' : 'not_in_nominal_list',
            fields: $nominal['data'] ?? [],
            matchType: $onList ? 'total' : 'none',
            // Keep the nominal-list block for audit; drop the heavy pdf/base64.
            raw: ['ineNominalList' => array_diff_key($nominal, ['pdf' => null])],
        );
    }
}
