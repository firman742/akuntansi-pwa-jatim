<?php

namespace App\Services\AccountingUsers\Incomes;

use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class StoreBulkIncomeService
{
    public function __construct(protected StoreIncomeService $singleStoreService)
    {

    }

    /**
     * Store multiple income transactions inside a single database transaction.
     *
     * @param array $data
     * @return array<Transaction>
     */
    public function handle(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $createdTransactions = [];
            $periodId = $data['period_id'];

            foreach ($data['items'] as $item) {
                // Injeksi period_id global ke masing-masing item transaksi
                $item['period_id'] = $periodId;

                // Menggunakan StoreIncomeService yang sudah ada untuk jurnal, upload file & audit log per baris
                $createdTransactions[] = $this->singleStoreService->handle($item);
            }

            return $createdTransactions;
        });
    }
}
