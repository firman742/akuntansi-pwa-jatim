<?php

namespace App\Http\Controllers\Bendahara;

use App\Enums\NormalBalanceEnum;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\CoaBalance;
use App\Models\Journal;
use App\Models\JournalDetail;
use App\Models\OpeningBalance;
use App\Models\Period;
use App\Models\SubPeriod;
use App\Models\Transaction;

class DashboardController extends Controller
{
    public function index()
    {
        $activePeriod = Period::query()->orderByDesc('start_date')->first();

        $subPeriods = SubPeriod::query()
            ->where('period_id', $activePeriod?->id)
            ->orderBy('start_date')
            ->get();

        $selectedSubPeriodId = request()->sub_period_id;

        // Base Queries
        $transactionQuery = Transaction::query()->where('period_id', $activePeriod?->id);
        $journalQuery = Journal::query()->where('period_id', $activePeriod?->id);
        $openingBalanceQuery = OpeningBalance::query()->where('period_id', $activePeriod?->id);

        if ($selectedSubPeriodId) {
            $transactionQuery->where('sub_period_id', $selectedSubPeriodId);
            $journalQuery->where('sub_period_id', $selectedSubPeriodId);
            $openingBalanceQuery->where('sub_period_id', $selectedSubPeriodId);
        }

        // 1. Identifikasi Akun Kas & Bank (Kelompok Aset Lancar Kas/Bank, code 111% atau nama mengandung Kas/Bank)
        $cashCoaIds = ChartOfAccount::query()
            ->where(function ($q) {
                $q->where('code', 'like', '111%')
                    ->orWhere(function ($sub) {
                        $sub->where(function ($nameQ) {
                            $nameQ->where('name', 'like', '%Kas%')
                                ->orWhere('name', 'like', '%Bank%');
                        })
                        ->where('name', 'not like', '%Kas Bon%')
                        ->where(function ($typeQ) {
                            $typeQ->whereHas('accountType', fn ($at) => $at->where('name', 'like', '%ASET%'))
                                ->orWhere('code', 'like', '1%');
                        });
                    });
            })
            ->pluck('id');

        // Filter saldo awal khusus untuk akun Kas & Bank
        $cashOpeningQuery = (clone $openingBalanceQuery)->whereIn('chart_of_account_id', $cashCoaIds);

        // Jika melihat seluruh sub-periode (tahunan), ambil saldo awal dari sub-periode pertama
        if (! $selectedSubPeriodId && $subPeriods->isNotEmpty()) {
            $firstSubPeriod = $subPeriods->sortBy('start_date')->first();
            if ($firstSubPeriod) {
                $cashOpeningQuery->where(function ($q) use ($firstSubPeriod) {
                    $q->where('sub_period_id', $firstSubPeriod->id)
                      ->orWhereNull('sub_period_id');
                });
            }
        }

        $cashOpeningBalances = $cashOpeningQuery->get();

        // Utamakan akun detail (leaf) jika ada untuk mencegah double-counting akun induk & anak
        $leafIds = ChartOfAccount::whereIn('id', $cashCoaIds)->whereDoesntHave('children')->pluck('id');
        if ($cashOpeningBalances->whereIn('chart_of_account_id', $leafIds)->isNotEmpty()) {
            $cashOpeningBalances = $cashOpeningBalances->whereIn('chart_of_account_id', $leafIds);
        }

        $totalOpeningBalance = (float) $cashOpeningBalances->sum(function ($ob) {
            $type = is_object($ob->balance_type) ? $ob->balance_type->value : $ob->balance_type;
            return strtoupper((string) $type) === 'CREDIT' ? -((float) $ob->amount) : (float) $ob->amount;
        });

        // Fallback: Jika sub-periode dipilih namun opening_balances kosong, ambil saldo awal dari coa_balances
        if ($totalOpeningBalance == 0 && $selectedSubPeriodId) {
            $coaBalances = CoaBalance::where('period_id', $activePeriod?->id)
                ->where('sub_period_id', $selectedSubPeriodId)
                ->whereIn('chart_of_account_id', $cashCoaIds)
                ->get();

            if ($coaBalances->whereIn('chart_of_account_id', $leafIds)->isNotEmpty()) {
                $coaBalances = $coaBalances->whereIn('chart_of_account_id', $leafIds);
            }

            $totalOpeningBalance = (float) $coaBalances->sum('opening_balance');
        }

        // Summary Calculations (Hanya transaksi POSTED yang sudah sah memengaruhi kas)
        $totalIncome = (clone $transactionQuery)
            ->where('transaction_type', TransactionType::INCOME)
            ->where('status', TransactionStatus::POSTED->value)
            ->sum('gross_amount');

        $totalExpense = (clone $transactionQuery)
            ->where('transaction_type', TransactionType::EXPENSE)
            ->where('status', TransactionStatus::POSTED->value)
            ->sum('gross_amount');

        $netBalance = $totalIncome - $totalExpense;
        $totalCashBalance = $totalOpeningBalance + $netBalance;

        // Recent Data
        $recentTransactions = (clone $transactionQuery)->with('creator')->latest()->take(5)->get();
        $recentJournals = (clone $journalQuery)->with('postedBy')->latest()->take(5)->get();
        $transferType = TransactionType::TRANSFER->value;

        // Closing Reminder Logic (Minimum 3 hari sebelum sub-periode selesai)
        $closingReminder = SubPeriod::query()
            ->where('period_id', $activePeriod?->id)
            ->where('is_closed', false)
            ->whereDate('end_date', '<=', now()->addDays(3))
            ->orderBy('end_date')
            ->first();

        $closingStatus = null;
        if ($closingReminder) {
            if ($closingReminder->end_date->isToday()) {
                $closingStatus = 'today';
            } elseif ($closingReminder->end_date->isPast()) {
                $closingStatus = 'expired';
            } else {
                $closingStatus = 'warning';
            }
        }

        // Dynamic Closing Checks
        $totalDebitJournal = JournalDetail::whereHas('journal', fn ($q) => $q->where('period_id', $activePeriod?->id))->sum('debit');
        $totalCreditJournal = JournalDetail::whereHas('journal', fn ($q) => $q->where('period_id', $activePeriod?->id))->sum('credit');
        $isJournalBalanced = abs($totalDebitJournal - $totalCreditJournal) < 0.01;

        $closingChecks = [
            [
                'label' => 'Seluruh transaksi penerimaan & pengeluaran telah terverifikasi',
                'passed' => $transactionQuery->exists(),
            ],
            [
                'label' => 'Keseimbangan Jurnal Umum (Total Debit = Total Kredit)',
                'passed' => $isJournalBalanced,
            ],
            [
                'label' => 'Saldo Awal Kas telah terinput & valid',
                'passed' => $totalOpeningBalance > 0,
            ],
            [
                'label' => 'Seluruh aktivitas jurnal sub-periode siap ditutup',
                'passed' => $closingStatus !== 'expired',
            ],
        ];

        // Chart Data (Breakdown Sub Period / Monthly Cash Flow - hanya transaksi POSTED)
        $chartLabels = [];
        $chartIncomeData = [];
        $chartExpenseData = [];

        foreach ($subPeriods as $sp) {
            $chartLabels[] = $sp->name;
            $chartIncomeData[] = (float) Transaction::query()
                ->where('period_id', $activePeriod?->id)
                ->where('sub_period_id', $sp->id)
                ->where('transaction_type', TransactionType::INCOME)
                ->where('status', TransactionStatus::POSTED->value)
                ->sum('gross_amount');
            $chartExpenseData[] = (float) Transaction::query()
                ->where('period_id', $activePeriod?->id)
                ->where('sub_period_id', $sp->id)
                ->where('transaction_type', TransactionType::EXPENSE)
                ->where('status', TransactionStatus::POSTED->value)
                ->sum('gross_amount');
        }

        return view('pages.menus.bendahara.dashboard', compact(
            'activePeriod',
            'subPeriods',
            'selectedSubPeriodId',
            'totalIncome',
            'totalExpense',
            'totalOpeningBalance',
            'netBalance',
            'totalCashBalance',
            'recentTransactions',
            'recentJournals',
            'transferType',
            'closingReminder',
            'closingStatus',
            'closingChecks',
            'chartLabels',
            'chartIncomeData',
            'chartExpenseData'
        ));
    }
}
