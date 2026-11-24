<?php

namespace App\Helpers;

use App\Enums\TransactionType;
use App\Models\ChartOfAccount;
use App\Models\Journal;
use App\Models\Period;
use App\Models\Transaction;
use Carbon\Carbon;

class TransactionNumberHelper
{
    /**
     * Generate unique transaction number
     *
     * Format:
     * TRX-{COA_CODE}-{PERIOD}-{SEQUENCE}
     * Example:
     * TRX-11100-202601-0001
     *
     * @param string $coaCode
     * @param string $periodCode
     * @param string $prefix
     * @return string
     */
    public static function generate(
        string $coaCode,
        string $periodCode,
        string $prefix = 'TRX'
    ): string {
        $prefixStr = "{$prefix}-{$coaCode}-{$periodCode}-";

        $lastNumber = Transaction::query()
            ->where('transaction_number', 'like', $prefixStr . '%')
            ->orderByRaw('LENGTH(transaction_number) DESC, transaction_number DESC')
            ->value('transaction_number');

        $sequence = 1;

        if ($lastNumber) {
            $parts = explode('-', $lastNumber);
            $lastSeq = (int) end($parts);
            $sequence = $lastSeq + 1;
        }

        do {
            $candidate = $prefixStr . str_pad($sequence, 4, '0', STR_PAD_LEFT);
            $exists = Transaction::where('transaction_number', $candidate)->exists();
            if ($exists) {
                $sequence++;
            }
        } while ($exists);

        return $candidate;
    }

    /**
     * Generate transaction number dynamically from transaction data and lines.
     *
     * @param array $data
     * @param array $lines
     * @param TransactionType|string $type
     * @return string
     */
    public static function generateForTransaction(
        array $data,
        array $lines = [],
        TransactionType|string $type = 'TRX'
    ): string {
        // 1. Tentukan Period Code (format Ym, contoh: 202601)
        $periodCode = null;

        if (!empty($data['period_code'])) {
            $periodCode = (string) $data['period_code'];
        } elseif (!empty($data['transaction_date'])) {
            $periodCode = Carbon::parse($data['transaction_date'])->format('Ym');
        } elseif (!empty($data['period_id'])) {
            $period = Period::find($data['period_id']);
            if ($period && $period->start_date) {
                $periodCode = Carbon::parse($period->start_date)->format('Ym');
            }
        }

        if (!$periodCode) {
            $periodCode = now()->format('Ym');
        }

        // 2. Tentukan COA Code (Akun Kas Utama / Akun Transaksi)
        $typePrefix = $type instanceof TransactionType
            ? ($type === TransactionType::INCOME ? 'INC' : 'EXP')
            : strtoupper((string) $type);

        $coaCode = null;
        $coaId = $data['cash_coa_id'] ?? $data['coa_id'] ?? ($lines[0]['coa_id'] ?? null);

        if ($coaId) {
            $coa = ChartOfAccount::find($coaId);
            if ($coa && !empty($coa->code)) {
                $coaCode = $coa->code;
            }
        }

        // Jika kode COA tidak ditemukan, gunakan prefix tipe transaksi (INC / EXP)
        if (!$coaCode) {
            $coaCode = $typePrefix ?: 'TRX';
        }

        return self::generate($coaCode, $periodCode, 'TRX');
    }

    /**
     * Generate unique journal number for a given transaction.
     *
     * Format:
     * JR-{COA_CODE}-{PERIOD}-{SEQUENCE} (diselaraskan dengan nomor transaksi)
     * Contoh:
     * JR-11100-202601-0001
     *
     * @param Transaction $transaction
     * @param string $prefix
     * @return string
     */
    public static function generateJournalNumber(
        Transaction $transaction,
        string $prefix = 'JR'
    ): string {
        $trxNumber = $transaction->transaction_number;

        if (!empty($trxNumber) && str_starts_with($trxNumber, 'TRX-')) {
            $baseJournalNumber = $prefix . substr($trxNumber, 3); // e.g. JR-11100-202601-0001
        } elseif (!empty($trxNumber)) {
            $baseJournalNumber = $prefix . '-' . $trxNumber;
        } else {
            $typePrefix = $transaction->transaction_type instanceof TransactionType
                ? ($transaction->transaction_type === TransactionType::INCOME ? 'INC' : 'EXP')
                : 'GEN';
            $periodCode = $transaction->transaction_date
                ? Carbon::parse($transaction->transaction_date)->format('Ym')
                : now()->format('Ym');
            $baseJournalNumber = "{$prefix}-{$typePrefix}-{$periodCode}";
        }

        $candidate = $baseJournalNumber;
        $sequence = 1;

        while (Journal::where('journal_number', $candidate)->exists()) {
            $candidate = $baseJournalNumber . '-' . str_pad($sequence, 2, '0', STR_PAD_LEFT);
            $sequence++;
        }

        return $candidate;
    }

    /**
     * Generate unique journal number directly based on COA and Period code.
     *
     * @param string $coaCode
     * @param string $periodCode
     * @param string $prefix
     * @return string
     */
    public static function generateJournal(
        string $coaCode,
        string $periodCode,
        string $prefix = 'JR'
    ): string {
        $prefixStr = "{$prefix}-{$coaCode}-{$periodCode}-";

        $lastNumber = Journal::query()
            ->where('journal_number', 'like', $prefixStr . '%')
            ->orderByRaw('LENGTH(journal_number) DESC, journal_number DESC')
            ->value('journal_number');

        $sequence = 1;

        if ($lastNumber) {
            $parts = explode('-', $lastNumber);
            $lastSeq = (int) end($parts);
            $sequence = $lastSeq + 1;
        }

        do {
            $candidate = $prefixStr . str_pad($sequence, 4, '0', STR_PAD_LEFT);
            $exists = Journal::where('journal_number', $candidate)->exists();
            if ($exists) {
                $sequence++;
            }
        } while ($exists);

        return $candidate;
    }
}

