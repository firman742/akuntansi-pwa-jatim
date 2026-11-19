<?php

namespace App\Services\AccountingUsers\Expenses;

use App\Enums\TransactionStatus;
use Exception;
use Illuminate\Support\Facades\DB;

class StoreBulkExpenseService
{
    public function __construct(protected StoreExpenseService $storeExpenseService) 
    {
        
    }

    /**
     * Memproses penyimpanan massal transaksi pengeluaran bersarang.
     *
     * @param array $data
     * @return int Jumlah transaksi yang berhasil disimpan
     * @throws Exception
     */
    public function handle(array $data): int
    {
        return DB::transaction(function () use ($data) {
            $periodId = $data['period_id'];
            $successCount = 0;

            foreach ($data['items'] as $item) {
                $expenseLines = [];
                $receiptFile = null;

                foreach ($item['expense_lines'] as $line) {
                    $expenseLines[] = [
                        'coa_id' => $line['expense_coa_id'],
                        'amount' => $line['amount'],
                        'description' => $line['description'],
                    ];

                    // Ambil file bukti pertama yang diunggah dari rincian item (jika ada)
                    if (! $receiptFile && isset($line['receipt_file']) && $line['receipt_file'] instanceof \Illuminate\Http\UploadedFile) {
                        $receiptFile = $line['receipt_file'];
                    }
                }

                $parentDescription = collect($expenseLines)->pluck('description')->filter()->implode(' dan ');

                $payload = [
                    'period_id' => $periodId,
                    'sub_period_id' => $item['sub_period_id'],
                    'transaction_date' => $item['transaction_date'],
                    'cash_coa_id' => $item['cash_coa_id'],
                    'description' => ! empty($parentDescription) ? $parentDescription : 'Transaksi Pengeluaran',
                    'status' => TransactionStatus::POSTED->value,
                    'expense_lines' => $expenseLines,
                ];

                if ($receiptFile) {
                    $payload['receipt_file'] = $receiptFile;
                }

                $this->storeExpenseService->handle($payload);
                $successCount++;
            }

            return $successCount;
        });
    }
}
