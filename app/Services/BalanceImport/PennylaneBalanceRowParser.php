<?php

namespace App\Services\BalanceImport;

use App\Services\Reconciliation\SignConvention;

/**
 * Transforme une ligne brute de balance Pennylane (Compte, Libellé, Débiteur/
 * Créditeur exercice courant et N-1) en solde signé unique — voir CLAUDE.md §7
 * et §10.
 */
class PennylaneBalanceRowParser
{
    /**
     * @param  array{account_code: string, label: string, debit_current: string, credit_current: string, debit_previous: string, credit_previous: string}  $row
     */
    public static function parse(array $row): ParsedBalanceRow
    {
        $debitCurrent = self::parseAmount($row['debit_current']);
        $creditCurrent = self::parseAmount($row['credit_current']);
        $debitPrevious = self::parseAmount($row['debit_previous']);
        $creditPrevious = self::parseAmount($row['credit_previous']);

        $currentBalance = SignConvention::fromDebitCredit($debitCurrent, $creditCurrent);
        $previousBalance = SignConvention::fromDebitCredit($debitPrevious, $creditPrevious);

        return new ParsedBalanceRow(
            accountCode: trim($row['account_code']),
            label: trim($row['label']),
            signedBalanceCents: $currentBalance,
            previousSignedBalanceCents: $previousBalance,
            hasMovements: $currentBalance !== $previousBalance,
        );
    }

    private static function parseAmount(string $raw): int
    {
        $trimmed = trim($raw);

        return $trimmed === '' ? 0 : FrenchAmountParser::parseToCents($trimmed);
    }
}
