<?php

namespace App\Http\Controllers\Bendahara;

use App\Enums\NormalBalanceEnum;
use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\JournalDetail;
use App\Models\OpeningBalance;
use App\Models\Period;
use App\Models\SubPeriod;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LedgerController extends Controller
{

    /**
     * Helper privat untuk mengolah data ledger (DRY principle)
     */
    private function getLedgerData(Request $request): array
    {
        $periods = Period::orderBy('created_at', 'desc')->get();

        $periodId = $request->period_id ?: ($periods->first()?->id);
        $coaId = $request->coa_id;
        $subPeriodId = $request->sub_period_id;
        $startDate = $request->start_date;
        $endDate = $request->end_date;

        $coas = ChartOfAccount::orderBy('code', 'asc')->get();
        $kasInduk = $coas->firstWhere('code', '11100');

        $subPeriods = collect();
        if ($periodId) {
            $subPeriods = SubPeriod::where('period_id', $periodId)
                ->orderBy('start_date')
                ->get();
        }

        $ledger = [];
        $openingBalance = 0;
        $runningBalance = 0;
        $endingBalance = 0;
        $totalDebitMutation = 0;
        $totalCreditMutation = 0;
        $coa = null;
        $ledgerMode = 'detail_split';
        $openingBalanceCreatedBy = '-';
        $openingBalanceDate = '-';
        $openingDebit = 0;
        $openingCredit = 0;

        if ($coaId && $periodId) {
            $coa = ChartOfAccount::findOrFail($coaId);
            $normalBalance = is_object($coa->normal_balance)
                ? $coa->normal_balance->value
                : (string) $coa->normal_balance;
            $isNormalDebit = strtoupper($normalBalance) === 'DEBIT';

            // 11110 (Kas di Tangan) pakai direct_detail agar tidak ter-split oleh akun beban lain.
            // 11100 (Kas) dan akun lain tetap pakai detail_split seperti semula.
            $requestedMode = $request->input('ledger_mode');
            if (in_array($requestedMode, ['detail_split', 'direct_detail'], true)) {
                $ledgerMode = $requestedMode;
            } elseif ($coa->code === '11110') {
                $ledgerMode = 'direct_detail';
            }

            // 1. OPENING BALANCE
            $opening = OpeningBalance::with('creator')
                ->where('chart_of_account_id', $coaId)
                ->where('period_id', $periodId)
                ->when(
                    $subPeriodId,
                    fn($q) => $q->where('sub_period_id', $subPeriodId),
                    fn($q) => $q->whereNull('sub_period_id')
                )
                ->first();

            if (!$opening && $subPeriodId) {
                $opening = OpeningBalance::with('creator')
                    ->where('chart_of_account_id', $coaId)
                    ->where('period_id', $periodId)
                    ->whereNull('sub_period_id')
                    ->first();
            }

            if ($opening) {
                $openingType = is_object($opening->balance_type)
                    ? $opening->balance_type->value
                    : (string) $opening->balance_type;
                $isOpeningDebit = $openingType === NormalBalanceEnum::DEBIT->value
                    || strtoupper($openingType) === 'DEBIT';

                if ($isOpeningDebit) {
                    $openingDebit = (float) $opening->amount;
                    $openingBalance = (float) $opening->amount;
                } else {
                    $openingCredit = (float) $opening->amount;
                    $openingBalance = -1 * (float) $opening->amount;
                }
            }

            $openingBalanceCreatedBy = $opening?->creator?->name ?? '-';
            $openingBalanceDate = $opening?->created_at
                ? Carbon::parse($opening->created_at)->format('d/m/Y')
                : '-';

            // 2. MUTASI SEBELUM START DATE
            $runningBalance = $openingBalance;
            $startBoundary = $startDate ? Carbon::parse($startDate)->startOfDay() : null;
            $endBoundary = $endDate ? Carbon::parse($endDate)->endOfDay() : null;

            if ($startBoundary) {
                $priorQuery = JournalDetail::where('journal_details.chart_of_account_id', $coaId)
                    ->whereHas('journal', function ($q) use ($periodId, $subPeriodId, $startBoundary) {
                        $q->where('period_id', $periodId)
                            ->when($subPeriodId, fn($sq) => $sq->where('sub_period_id', $subPeriodId))
                            ->where('journal_date', '<', $startBoundary)
                            ->whereNotNull('transaction_id');
                    });

                $priorDebit = (float) (clone $priorQuery)->sum('debit');
                $priorCredit = (float) (clone $priorQuery)->sum('credit');

                $runningBalance += $isNormalDebit
                    ? ($priorDebit - $priorCredit)
                    : ($priorCredit - $priorDebit);
            }

            // 3. TRANSAKSI PERIODE BERJALAN (pertahankan semua penerimaan & pengeluaran)
            $transactions = JournalDetail::with(['journal.postedBy', 'journal.transaction'])
                ->where('journal_details.chart_of_account_id', $coaId)
                ->whereHas('journal', function ($q) use ($periodId, $subPeriodId, $startBoundary, $endBoundary) {
                    $q->where('period_id', $periodId)
                        ->when($subPeriodId, fn($sq) => $sq->where('sub_period_id', $subPeriodId))
                        ->whereNotNull('transaction_id');

                    if ($startBoundary && $endBoundary) {
                        $q->whereBetween('journal_date', [$startBoundary, $endBoundary]);
                    } elseif ($startBoundary) {
                        $q->where('journal_date', '>=', $startBoundary);
                    } elseif ($endBoundary) {
                        $q->where('journal_date', '<=', $endBoundary);
                    }
                })
                ->join('journals', 'journals.id', '=', 'journal_details.journal_id')
                ->orderBy('journals.journal_date', 'asc')
                ->orderBy('journals.created_at', 'asc')
                ->orderBy('journal_details.id', 'asc')
                ->select('journal_details.*')
                ->get();

            $journalIds = $transactions->pluck('journal_id')->unique()->values();
            $detailsByJournal = $journalIds->isEmpty()
                ? collect()
                : JournalDetail::with('chartOfAccount')
                ->whereIn('journal_id', $journalIds)
                ->get()
                ->groupBy('journal_id');

            // 4. HITUNG RUNNING BALANCE & BREAKDOWN
            foreach ($transactions as $trx) {
                $trxDebit = (float) $trx->debit;
                $trxCredit = (float) $trx->credit;
                $trxDate = Carbon::parse($trx->journal->journal_date);
                $journalNumber = $trx->journal->journal_number ?? '-';
                $trxNumber = $trx->journal->transaction?->transaction_number ?? null;
                $postedBy = $trx->journal->postedBy?->name ?? '-';

                $journalDetails = $detailsByJournal->get($trx->journal_id, collect());
                $opposingDetails = $journalDetails->where('chart_of_account_id', '!=', $coaId);

                if ($ledgerMode === 'direct_detail') {
                    // MODE 11110: 1 baris per journal_detail milik $coaId (tanpa split rasio)
                    $totalDebitMutation += $trxDebit;
                    $totalCreditMutation += $trxCredit;

                    $runningBalance += $isNormalDebit
                        ? ($trxDebit - $trxCredit)
                        : ($trxCredit - $trxDebit);

                    $oppCode = '-';
                    $oppName = '-';

                    if ($coa->code === '11110' && $kasInduk) {
                        $kasIndukRow = $opposingDetails->firstWhere('chart_of_account_id', $kasInduk->id);
                        if ($kasIndukRow) {
                            $oppCode = $kasInduk->code;
                            $oppName = $kasInduk->name;
                        }
                    }

                    if ($oppCode === '-') {
                        $uniqueOpposing = $opposingDetails
                            ->pluck('chartOfAccount')
                            ->filter()
                            ->unique('id')
                            ->values();

                        if ($uniqueOpposing->count() === 1) {
                            $oppCode = $uniqueOpposing->first()->code;
                            $oppName = $uniqueOpposing->first()->name;
                        } elseif ($uniqueOpposing->count() > 1) {
                            $oppCode = $uniqueOpposing->pluck('code')->implode(', ');
                            $oppName = $uniqueOpposing->pluck('name')->implode(' / ');
                        }
                    }

                    $ledger[] = [
                        'date'                  => $trxDate,
                        'journal_number'        => $journalNumber,
                        'transaction_number'    => $trxNumber,
                        'description'           => $trx->description ?? $trx->journal->description ?? '-',
                        'posted_by'             => $postedBy,
                        'debit'                 => $trxDebit,
                        'credit'                => $trxCredit,
                        'current_balance'       => $runningBalance,
                        'normal_balance'        => $normalBalance,
                        'opposing_account_code' => $oppCode,
                        'opposing_account_name' => $oppName,
                    ];
                } else {
                    // MODE 11100 & AKUN LAIN: pertahankan breakdown per transaction_detail / opposing account
                    $oppCount = $opposingDetails->count();

                    if ($oppCount === 0) {
                        // Penerimaan / jurnal yang tidak punya baris lawan terpisah di journal_details
                        $totalDebitMutation += $trxDebit;
                        $totalCreditMutation += $trxCredit;

                        $runningBalance += $isNormalDebit
                            ? ($trxDebit - $trxCredit)
                            : ($trxCredit - $trxDebit);

                        $ledger[] = [
                            'date'                  => $trxDate,
                            'journal_number'        => $journalNumber,
                            'transaction_number'    => $trxNumber,
                            'description'           => $trx->description ?? $trx->journal->description ?? '-',
                            'posted_by'             => $postedBy,
                            'debit'                 => $trxDebit,
                            'credit'                => $trxCredit,
                            'current_balance'       => $runningBalance,
                            'normal_balance'        => $normalBalance,
                            'opposing_account_code' => '-',
                            'opposing_account_name' => '-',
                        ];
                    } elseif ($oppCount === 1) {
                        $totalDebitMutation += $trxDebit;
                        $totalCreditMutation += $trxCredit;

                        $runningBalance += $isNormalDebit
                            ? ($trxDebit - $trxCredit)
                            : ($trxCredit - $trxDebit);

                        $opp = $opposingDetails->first();

                        $ledger[] = [
                            'date'                  => $trxDate,
                            'journal_number'        => $journalNumber,
                            'transaction_number'    => $trxNumber,
                            'description'           => $trx->description ?? $trx->journal->description ?? '-',
                            'posted_by'             => $postedBy,
                            'debit'                 => $trxDebit,
                            'credit'                => $trxCredit,
                            'current_balance'       => $runningBalance,
                            'normal_balance'        => $normalBalance,
                            'opposing_account_code' => $opp?->chartOfAccount?->code ?? '-',
                            'opposing_account_name' => $opp?->chartOfAccount?->name ?? '-',
                        ];
                    } else {
                        $totalOpposingAmount = $opposingDetails->sum(
                            fn($d) => (float) $d->debit + (float) $d->credit
                        );

                        foreach ($opposingDetails as $opp) {
                            $oppAmount = (float) $opp->debit + (float) $opp->credit;
                            $ratio = $totalOpposingAmount > 0
                                ? ($oppAmount / $totalOpposingAmount)
                                : (1 / $oppCount);

                            $splitDebit = $trxDebit * $ratio;
                            $splitCredit = $trxCredit * $ratio;

                            $totalDebitMutation += $splitDebit;
                            $totalCreditMutation += $splitCredit;

                            $runningBalance += $isNormalDebit
                                ? ($splitDebit - $splitCredit)
                                : ($splitCredit - $splitDebit);

                            $ledger[] = [
                                'date'                  => $trxDate,
                                'journal_number'        => $journalNumber,
                                'transaction_number'    => $trxNumber,
                                'description'           => $opp->description ?? $trx->description ?? $trx->journal->description ?? '-',
                                'posted_by'             => $postedBy,
                                'debit'                 => $splitDebit,
                                'credit'                => $splitCredit,
                                'current_balance'       => $runningBalance,
                                'normal_balance'        => $normalBalance,
                                'opposing_account_code' => $opp->chartOfAccount?->code ?? '-',
                                'opposing_account_name' => $opp->chartOfAccount?->name ?? '-',
                            ];
                        }
                    }
                }
            }

            $endingBalance = $runningBalance;
        }

        $selectedPeriod = $periodId ? Period::find($periodId) : null;
        $selectedSubPeriod = $subPeriodId ? SubPeriod::find($subPeriodId) : null;

        return compact(
            'periods',
            'periodId',
            'selectedPeriod',
            'selectedSubPeriod',
            'coas',
            'coa',
            'ledgerMode',
            'ledger',
            'openingBalance',
            'openingDebit',
            'openingCredit',
            'runningBalance',
            'endingBalance',
            'totalDebitMutation',
            'totalCreditMutation',
            'subPeriods',
            'subPeriodId',
            'startDate',
            'endDate',
            'openingBalanceCreatedBy',
            'openingBalanceDate'
        );
    }

    public function index(Request $request)
    {
        $data = $this->getLedgerData($request);
        return view('pages.menus.bendahara.ledgers.index', $data);
    }

    public function export(Request $request)
    {
        $data = $this->getLedgerData($request);

        if (!$data['coa']) {
            return redirect()->back()->with('error', 'Silakan pilih akun terlebih dahulu untuk mengeksport PDF.');
        }

        $pdf = Pdf::loadView('pages.menus.bendahara.ledgers.pdf', $data)
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled'      => true,
            ]);

        $fileName = 'Buku_Besar_' . Str::slug($data['coa']->code . '_' . $data['coa']->name) . '.pdf';

        return $pdf->stream($fileName);
    }
}
