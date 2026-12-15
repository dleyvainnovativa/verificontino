<?php

namespace App\Services\Verificamex;

use App\Contracts\VerificamexClient;
use App\DataObjects\IneFields;
use App\DataObjects\IneValidationResult;

/**
 * Deterministic stand-in for Verificamex nominal-list validation, used until
 * real credentials are configured. Drive the outcome with config:
 *
 *   config('verification.verificamex.fake_scenario') =
 *     'approve'     → INE on the nominal list (valid)
 *     'reject_ine'  → INE not on the nominal list
 *
 * You can also force a scenario per session by putting `_fake_scenario` in
 * the extracted fields' raw bag (handy in seeders).
 */
class FakeVerificamexClient implements VerificamexClient
{
    public function __construct(
        private readonly string $defaultScenario = 'approve',
    ) {
    }

    public function validateIne(IneFields $fields): IneValidationResult
    {
        $scenario = $fields->raw['_fake_scenario'] ?? $this->defaultScenario;

        if ($scenario === 'reject_ine') {
            return new IneValidationResult(
                valid: false,
                status: 'not_in_nominal_list',
                fields: ['nominal_list' => false],
                matchType: 'none',
                raw: ['_fake' => true, '_scenario' => $scenario],
            );
        }

        return new IneValidationResult(
            valid: true,
            status: 'in_nominal_list',
            fields: ['nominal_list' => true],
            matchType: 'total',
            raw: ['_fake' => true, '_scenario' => $scenario],
        );
    }
}
