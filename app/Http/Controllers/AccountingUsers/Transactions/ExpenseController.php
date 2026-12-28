<?php

namespace App\Http\Controllers\AccountingUsers\Transactions;

use App\Enums\NormalBalanceEnum;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Helpers\CashBalanceHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\AccountingUsers\Transactions\Expenses\StoreBulkExpenseRequest;
use App\Http\Requests\AccountingUsers\Transactions\Expenses\StoreExpenseRequest;
use App\Http\Requests\AccountingUsers\Transactions\Expenses\UpdateExpenseRequest;
use App\Models\ChartOfAccount;
use App\Models\Period;
use App\Models\SubPeriod;
use App\Models\Transaction;
use App\Models\UserAccount;
use App\Services\AccountingUsers\Expenses\DestroyExpenseService;
use App\Services\AccountingUsers\Expenses\PostTransactionExpenseService;
use App\Services\AccountingUsers\Expenses\StoreBulkExpenseService;
use App\Services\AccountingUsers\Expenses\StoreExpenseService;
use App\Services\AccountingUsers\Expenses\UpdateExpenseService;
use App\Services\AccountingUsers\GoogleDriveService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    // /**
    //  * ExpenseController constructor.
    //  * Force refresh Google Drive access token for receipt transactions and set it in the filesystem configuration.
    //  *
    //  * @param GoogleDriveService $googleDriveService
    //  */
    // public function __construct(public GoogleDriveService $googleDriveService)
    // {
    //     config(['filesystems.disks.google_receipt_transaction.accessToken' => $this->googleDriveService->getAccessToken()]);
    // }

    /**
     * Display a listing of expense transactions for monitoring.
     *
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        $query = Transaction::with([
            'creator:id,name',
            'transactionLines.chartOfAccount:id,code,name',
            'period:id,name,start_date,end_date',
            'subPeriod:id,name,start_date,end_date,is_closed',
        ])
            ->where('transaction_type', TransactionType::EXPENSE)
            ->where('created_by', Auth::id());

        // ================= SEARCH (COA / Deskripsi / No Transaksi) =================
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('transactionLines.chartOfAccount', function ($qCoa) use ($search) {
                        $qCoa->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        // ================= FILTERS =================
        if ($request->filled('period_id')) {
            $query->where('period_id', $request->period_id);
        }

        if ($request->filled('sub_period_id')) {
            $query->where('sub_period_id', $request->sub_period_id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // ================= MONITORING STATS (SPESIFIK PENGELUARAN) =================
        $statsQuery = clone $query;
        $stats = [
            'total_amount' => (clone $statsQuery)->sum('gross_amount'),
            'total_count' => (clone $statsQuery)->count(),
            'posted_count' => (clone $statsQuery)->where('status', TransactionStatus::POSTED)->count(),
            'draft_count' => (clone $statsQuery)->where('status', TransactionStatus::DRAFT)->count(),
        ];

        // ================= EXECUTE QUERY =================
        $transactions = $query
            ->latest('transaction_date')
            ->latest('created_at')
            ->get();

        // ================= FILTER DATA =================
        $periods = Period::query()->select('id', 'name', 'start_date', 'end_date')->get();

        $subPeriods = collect();
        if ($request->filled('period_id')) {
            $subPeriods = SubPeriod::where('period_id', $request->period_id)
                ->orderBy('start_date')
                ->get();
        }

        return view('pages.menus.user.transactions.expenses.index', compact(
            'transactions',
            'stats',
            'periods',
            'subPeriods'
        ));
    }

    /**
     * Display the specified resource.
     *
     * @param string $id
     * @return View
     * @throws Exception
     */
    public function show(string $id): View
    {
        $transaction = Transaction::with([
            'creator:id,name,email',
            'transactionLines.chartOfAccount:id,code,name',
            'period:id,name,start_date,end_date',
            'subPeriod:id,name,start_date,end_date,is_closed',
        ])
            ->where('transaction_type', TransactionType::EXPENSE)
            ->findOrFail($id);

        return view('pages.menus.user.transactions.expenses.show', compact('transaction'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @throws Exception
     */
    public function create(): View
    {
        $userId = Auth::id();

        // ── Period ─────────────────────────────────────────
        $activePeriod = Period::query()
            ->orderByDesc('start_date')
            ->first();

        if (! $activePeriod) {
            throw new Exception(
                'Anda tidak bisa melakukan transaksi karena tidak ada periode aktif. Silakan hubungi administrator.'
            );
        }

        $selectedPeriodId = $activePeriod->id;

        $subPeriods = SubPeriod::where('period_id', $selectedPeriodId)
            ->where('is_closed', false)
            ->orderBy('start_date')
            ->get();

        $selectedSubPeriodId = request('sub_period_id')
            ?? $subPeriods->first()?->id;

        // ── Kas User (Via user_accounts & match saldo di coa_balances) ──
        $cashCoas = UserAccount::query()
            ->with(['coa'])
            ->where('user_id', $userId)
            ->get()
            ->map(function ($account) use ($selectedPeriodId, $selectedSubPeriodId) {
                $coa = $account->coa;
                $balance = CashBalanceHelper::getBalance(
                    $coa->id,
                    $selectedPeriodId,
                    $selectedSubPeriodId
                );

                return [
                    'coa_id' => $coa->id,
                    'coa_code' => $coa->code,
                    'coa_name' => $coa->name,
                    'remaining_balance' => (float) $balance,
                ];
            })
            ->sortBy('coa_code')
            ->values();

        // ── Semua akun Pengeluaran / COA Aktif ────────────────
        $expenseCoas = ChartOfAccount::query()
            ->where('is_active', true)
            ->orderBy('code', 'asc')
            ->get();

        return view('pages.menus.user.transactions.expenses.create', compact(
            'cashCoas',
            'expenseCoas',
            'subPeriods',
            'selectedPeriodId',
            'selectedSubPeriodId'
        ));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param StoreExpenseService $service
     * @param StoreExpenseRequest $request
     * @return RedirectResponse
     * @throws Exception
     */
    public function store(StoreExpenseService $service, StoreExpenseRequest $request): RedirectResponse
    {
        try {
            $service->handle($request->validated());

            return redirect()
                ->route('user.transactions.expenses.index')
                ->with('success', 'Transaksi Pengeluaran berhasil disimpan');
        } catch (Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan saat menyimpan transaksi pengeluaran: ' . $e->getMessage());
        }
    }

    public function createBulk(): View
    {
        $userId = Auth::id();

        $activePeriod = Period::query()
            ->orderByDesc('start_date')
            ->first();

        if (! $activePeriod) {
            throw new Exception(
                'Anda tidak bisa melakukan transaksi karena tidak ada periode aktif. Silakan hubungi administrator.'
            );
        }

        $selectedPeriodId = $activePeriod->id;

        $subPeriods = SubPeriod::where('period_id', $selectedPeriodId)
            ->where('is_closed', false)
            ->orderBy('start_date')
            ->get();

        $cashCoas = UserAccount::query()
            ->with(['coa'])
            ->where('user_id', $userId)
            ->get()
            ->map(function ($account) use ($selectedPeriodId) {
                $coa = $account->coa;
                $balance = CashBalanceHelper::getBalance(
                    $coa->id,
                    $selectedPeriodId,
                    null
                );

                return [
                    'coa_id' => $coa->id,
                    'coa_code' => $coa->code,
                    'coa_name' => $coa->name,
                    'remaining_balance' => (float) $balance,
                ];
            })
            ->sortBy('coa_code')
            ->values();

        $expenseCoas = ChartOfAccount::query()
            ->where('is_active', true)
            ->orderBy('code', 'asc')
            ->get();

        return view('pages.menus.user.transactions.expenses.create-bulk', compact(
            'cashCoas',
            'expenseCoas',
            'subPeriods',
            'selectedPeriodId'
        ));
    }

    /**
     * Simpan transaksi pengeluaran massal ke database.
     */
    public function storeBulk(StoreBulkExpenseService $service, StoreBulkExpenseRequest $request): RedirectResponse
    {
        try {
            $count = $service->handle($request->validated());

            return redirect()
                ->route('user.transactions.expenses.index')
                ->with('success', "Berhasil menyimpan {$count} transaksi pengeluaran secara massal.");
        } catch (Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan saat menyimpan transaksi massal: ' . $e->getMessage());
        }
    }
    /**
     * Show the form for editing the specified resource.
     *
     * @param string $id
     * @return View
     * @throws Exception
     */
    public function edit(string $id): View|RedirectResponse
    {
        $userId = Auth::id();

        $transaction = Transaction::with(['transactionLines.chartOfAccount', 'period', 'subPeriod'])
            ->where('transaction_type', TransactionType::EXPENSE)
            ->where('created_by', $userId)
            ->findOrFail($id);

        $selectedPeriodId = $transaction->period_id;
        $selectedSubPeriodId = $transaction->sub_period_id;

        $subPeriods = SubPeriod::where('period_id', $selectedPeriodId)
            ->where('is_closed', false)
            ->orderBy('start_date')
            ->get();

        // ── Kas User ──
        $cashCoas = UserAccount::query()
            ->with(['coa'])
            ->where('user_id', $userId)
            ->get()
            ->map(function ($account) use ($selectedPeriodId, $selectedSubPeriodId) {
                $coa = $account->coa;
                $balance = CashBalanceHelper::getBalance(
                    $coa->id,
                    $selectedPeriodId,
                    $selectedSubPeriodId
                );

                return [
                    'coa_id' => $coa->id,
                    'coa_code' => $coa->code,
                    'coa_name' => $coa->name,
                    'remaining_balance' => (float) $balance,
                ];
            })
            ->sortBy('coa_code')
            ->values();

        $expenseCoas = ChartOfAccount::query()
            ->where('is_active', true)
            ->orderBy('code', 'asc')
            ->get();

        // Format data baris transaksi lama (DEBIT)
        $oldLines = $transaction->transactionLines
            ->where('position', NormalBalanceEnum::DEBIT->value)
            ->map(fn($line) => [
                'coa_id' => $line->chart_of_account_id,
                'amount' => (float) $line->amount,
                'description' => $line->description ?? '',
            ])->values();

        // Ambil COA ID akun kas yang dipakai (CREDIT)
        $currentCashLine = $transaction->transactionLines
            ->where('position', NormalBalanceEnum::CREDIT->value)
            ->first();

        $selectedCashCoaId = $currentCashLine?->chart_of_account_id ?? '';
        $selectedCashName = '-';

        if ($currentCashLine && $currentCashLine->chartOfAccount) {
            $selectedCashName = $currentCashLine->chartOfAccount->code . ' - ' . $currentCashLine->chartOfAccount->name;
        }

        $oldDate = $transaction->transaction_date->format('Y-m-d');
        $oldTotal = (float) $transaction->gross_amount;
        $subPeriodName = $transaction->subPeriod?->name ?? '-';

        // ── Data Bukti Transaksi Eksisting (Google Drive) ──
        $existingReceiptPath = $transaction->receipt_path;
        $existingReceiptUrl = $transaction->receipt_url;
        $existingReceiptName = $existingReceiptPath ? basename($existingReceiptPath) : '';
        $isExistingImage = $existingReceiptPath && preg_match('/\.(jpg|jpeg|png|webp)$/i', $existingReceiptPath);

        if ($transaction->subPeriod?->is_closed && ! \App\Helpers\SettingHelper::allowEditDeleteClosedSubPeriod()) {
            return redirect()
                ->route('user.transactions.expenses.index')
                ->with('error', 'Sub periode sudah ditutup. Aktifkan mode koreksi terlebih dahulu untuk mengedit transaksi ini.');
        }

        return view('pages.menus.user.transactions.expenses.edit', compact(
            'transaction',
            'cashCoas',
            'expenseCoas',
            'subPeriods',
            'selectedPeriodId',
            'selectedSubPeriodId',
            'oldLines',
            'selectedCashCoaId',
            'selectedCashName',
            'oldDate',
            'oldTotal',
            'subPeriodName',
            'existingReceiptPath',
            'existingReceiptUrl',
            'existingReceiptName',
            'isExistingImage'
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateExpenseRequest $request, string $id, UpdateExpenseService $service): RedirectResponse
    {
        try {
            $service->handle($id, $request->validated());

            return redirect()
                ->route('user.transactions.expenses.index')
                ->with('success', 'Transaksi Pengeluaran berhasil diperbarui');
        } catch (Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan saat memperbarui transaksi pengeluaran: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified expense transaction from storage.
     *
     * @param DestroyExpenseService $service
     * @param string $id
     * @return RedirectResponse
     */
    public function destroy(DestroyExpenseService $service, string $id): RedirectResponse
    {
        try {
            $transaction = Transaction::with(['subPeriod'])
                ->where('transaction_type', TransactionType::EXPENSE)
                ->where('created_by', Auth::id())
                ->findOrFail($id);

            $service->handle($transaction);

            return redirect()
                ->route('user.transactions.expenses.index')
                ->with('success', 'Transaksi Pengeluaran berhasil dihapus.');
        } catch (Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Terjadi kesalahan saat menghapus transaksi pengeluaran: ' . $e->getMessage());
        }
    }

    /**
     * Post the specified resource in storage.
     *
     * @param string $id
     * @param PostTransactionExpenseService $service
     * @return RedirectResponse
     * @throws Exception
     */
    public function post(string $id, PostTransactionExpenseService $service): RedirectResponse
    {
        try {
            $service->handle($id);

            return redirect()
                ->route('user.transactions.expenses.index')
                ->with('success', 'Transaksi Pengeluaran berhasil diposting');
        } catch (Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan saat memposting transaksi pengeluaran: ' . $e->getMessage());
        }
    }

    /**
     * Get the cash balance for a specific COA and period.
     */
    public function getCashBalance(Request $request)
    {
        $coaId = $request->coa_id;
        $periodId = $request->period_id;
        $subPeriodId = $request->sub_period_id;

        if (! $coaId || ! $periodId) {
            return response()->json([
                'balance' => 0,
            ]);
        }

        $balance = CashBalanceHelper::getBalance(
            $coaId,
            $periodId,
            $subPeriodId
        );

        return response()->json([
            'balance' => $balance,
        ]);
    }
}
