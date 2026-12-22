<?php

namespace App\Services\BalanceImport;

final readonly class ParsedBalanceRow
{
    public function __construct(
        public string $accountCode,
        public string $label,
        public int $signedBalanceCents,
        public int $previousSignedBalanceCents,
        public bool $hasMovements,
    ) {
    }
}
