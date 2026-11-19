@extends('layouts.app')

@section('title', 'Input Massal Transaksi Pengeluaran')

@section('content')

    {{-- HEADER & BREADCRUMB --}}
    <x-common.page-breadcrumb defaultTitle="Bulk Transaksi Pengeluaran" pageTitle="Input Massal Pengeluaran"
        pageDescription="Catat beberapa transaksi pengeluaran kas berserta rincian detailnya secara efisien"
        pageIcon="transaction" parentTitle="Transaksi Pengeluaran" :parentRoute="route('user.transactions.expenses.index')" currentTitle="Input Massal" />

    <div class="mb-5 flex items-center justify-between">
        <a href="{{ route('user.transactions.expenses.index') }}">
            <x-ui.button variant="outline" size="sm"
                class="inline-flex items-center gap-2 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Kembali
            </x-ui.button>
        </a>
    </div>

    {{-- ALERTS --}}
    @if (session('error'))
        <div class="mb-6">
            <x-ui.alert variant="error" title="Gagal Menyimpan" message="{{ session('error') }}" />
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6">
            <x-ui.alert variant="error" title="Terjadi Kesalahan Validasi">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li class="text-sm text-rose-600 dark:text-rose-400">{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        </div>
    @endif

    @if (session('success'))
        <div class="mb-6">
            <x-ui.alert variant="success" title="Berhasil" message="{{ session('success') }}" />
        </div>
    @endif

    {{-- MAIN FORM CONTAINER (LAYOUT SINGLE COLUMN) --}}
    <div class="max-w-5xl mx-auto pb-12" x-data="bulkExpenseForm(@js($cashCoas), @js($subPeriods), @js($expenseCoas))" x-init="init()">
        <form action="{{ route('user.transactions.expenses.store-bulk') }}" method="POST" enctype="multipart/form-data"
            class="space-y-6">
            @csrf
            <input type="hidden" name="period_id" value="{{ $selectedPeriodId }}">

            {{-- HEADER CONTROL BAR --}}
            <div
                class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Entri Massal Pengeluaran Kas</h3>
                </div>
                <button type="button" @click="addRow()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 dark:bg-indigo-950/60 dark:hover:bg-indigo-900/80 dark:text-indigo-400 rounded-xl text-xs font-semibold transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    + Tambah Card Transaksi
                </button>
            </div>

            {{-- DYNAMIC TRANSACTION CARDS --}}
            <template x-for="(item, cardIndex) in items" :key="item.id">
                <div
                    class="p-6 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs space-y-5">

                    {{-- CARD HEADER --}}
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                        <div class="flex items-center gap-2">
                            <span
                                class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-indigo-100 text-indigo-700 dark:bg-indigo-950/80 dark:text-indigo-400 text-xs font-bold"
                                x-text="`#${cardIndex + 1}`"></span>
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200">Transaksi Pengeluaran
                                Header</span>
                        </div>

                        <div class="flex items-center gap-2">
                            {{-- DUPLIKASI CARD --}}
                            <button type="button" @click="duplicateRow(cardIndex)" title="Salin seluruh card transaksi ini"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-[11px] font-medium text-slate-600 dark:text-slate-300 hover:border-indigo-400 hover:text-indigo-600 transition-colors cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                Duplikasi Transaksi
                            </button>

                            {{-- HAPUS CARD --}}
                            <button type="button" @click="removeRow(cardIndex)" x-show="items.length > 1"
                                title="Hapus card transaksi ini"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-rose-200 dark:border-rose-900/40 bg-rose-50 dark:bg-rose-950/30 text-[11px] font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-100 transition-colors cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                Hapus
                            </button>
                        </div>
                    </div>

                    {{-- MASTER INFO HEADER: SUB PERIODE, TANGGAL, KAS SUMBER --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        {{-- Sub Periode --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                Sub Periode <span class="text-rose-500">*</span>
                            </label>
                            <select :name="`items[${cardIndex}][sub_period_id]`" x-model="item.sub_period_id"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs"
                                required>
                                <option value="">-- Pilih Sub Periode --</option>
                                <template x-for="sp in defaultSubPeriods" :key="sp.id">
                                    <option :value="sp.id" x-text="sp.name"></option>
                                </template>
                            </select>
                        </div>

                        {{-- Tanggal Transaksi --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                Tanggal Transaksi <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" :name="`items[${cardIndex}][transaction_date]`"
                                x-model="item.transaction_date"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs"
                                required>
                        </div>

                        {{-- Akun Kas Sumber & Live Balance --}}
                        <div class="space-y-1">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                    Sumber Kas <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-[11px] font-semibold"
                                    :class="getItemBalance(item.cash_coa_id) < 0 ? 'text-rose-600 dark:text-rose-400' :
                                        'text-slate-600 dark:text-slate-400'"
                                    x-text="'Saldo: Rp ' + formatNumber(getItemBalance(item.cash_coa_id))">
                                </span>
                            </div>
                            <select :name="`items[${cardIndex}][cash_coa_id]`" x-model="item.cash_coa_id"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs"
                                required>
                                <option value="">-- Pilih Sumber Kas --</option>
                                <template x-for="c in defaultCashCoas" :key="c.coa_id">
                                    <option :value="c.coa_id" x-text="`${c.coa_code} - ${c.coa_name}`"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    {{-- SECTION RINCIAN AKUN TUJUAN (EXPENSE LINES INSIDE CARD) --}}
                    <div class="pt-2 space-y-3">
                        <div
                            class="flex items-center justify-between border-t border-slate-100 dark:border-slate-800 pt-3">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                Rincian Akun Pengeluaran
                            </h4>
                            <button type="button" @click="addExpenseLine(cardIndex)"
                                class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">
                                + Tambah Detail Item
                            </button>
                        </div>

                        {{-- LOOPING EXPENSE LINES --}}
                        <div class="space-y-3">
                            <template x-for="(line, lineIndex) in item.expense_lines" :key="line.id">
                                <div
                                    class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/70 space-y-3">

                                    {{-- LINE HEADER --}}
                                    <div
                                        class="flex items-center justify-between pb-2 border-b border-slate-200/60 dark:border-slate-700/60">
                                        <span class="text-[11px] font-bold text-slate-600 dark:text-slate-400"
                                            x-text="`Item #${lineIndex + 1}`"></span>
                                        <button type="button" @click="removeExpenseLine(cardIndex, lineIndex)"
                                            x-show="item.expense_lines.length > 1"
                                            class="text-rose-500 hover:text-rose-700 dark:hover:text-rose-400 text-[11px] font-semibold cursor-pointer">
                                            Hapus Item
                                        </button>
                                    </div>

                                    {{-- LINE FIELDS GRID --}}
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                        {{-- Akun Pengeluaran --}}
                                        <div class="space-y-1">
                                            <label
                                                class="block text-[11px] font-medium text-slate-700 dark:text-slate-300">
                                                Akun Pengeluaran <span class="text-rose-500">*</span>
                                            </label>
                                            <select
                                                :name="`items[${cardIndex}][expense_lines][${lineIndex}][expense_coa_id]`"
                                                x-model="line.expense_coa_id"
                                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs"
                                                required>
                                                <option value="">-- Pilih Akun Keluar --</option>
                                                <template x-for="exp in defaultExpenseCoas" :key="exp.id">
                                                    <option :value="exp.id" x-text="`${exp.code} - ${exp.name}`">
                                                    </option>
                                                </template>
                                            </select>
                                        </div>

                                        {{-- Nominal --}}
                                        <div class="space-y-1">
                                            <label
                                                class="block text-[11px] font-medium text-slate-700 dark:text-slate-300">
                                                Nominal (Rp) <span class="text-rose-500">*</span>
                                            </label>
                                            <input type="text" placeholder="Rp 0" :value="line.display_amount"
                                                @input="formatAmount(cardIndex, lineIndex, $event)"
                                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500 font-medium shadow-xs"
                                                required>
                                            <input type="hidden"
                                                :name="`items[${cardIndex}][expense_lines][${lineIndex}][amount]`"
                                                :value="line.amount">
                                        </div>

                                        {{-- Keterangan --}}
                                        <div class="space-y-1">
                                            <label
                                                class="block text-[11px] font-medium text-slate-700 dark:text-slate-300">
                                                Keterangan Detail <span class="text-rose-500">*</span>
                                            </label>
                                            <input type="text"
                                                :name="`items[${cardIndex}][expense_lines][${lineIndex}][description]`"
                                                x-model="line.description" placeholder="Catatan detail item..."
                                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs py-2 px-3 focus:border-indigo-500 focus:ring-indigo-500 shadow-xs"
                                                required>
                                        </div>
                                    </div>

                                    {{-- BUKTI TRANSAKSI (DROPZONE) --}}
                                    <div class="space-y-1 pt-1">
                                        <label class="block text-[11px] font-medium text-slate-700 dark:text-slate-300">
                                            Bukti Transaksi <span class="text-slate-400 font-normal">(Opsional)</span>
                                        </label>

                                        <div class="flex items-center justify-center w-full">
                                            <label :for="`receipt_file_${cardIndex}_${lineIndex}`"
                                                class="flex flex-col items-center justify-center w-full h-20 border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl cursor-pointer bg-slate-50/50 dark:bg-slate-800/40 hover:bg-slate-100/80 dark:hover:bg-slate-800 hover:border-indigo-500 dark:hover:border-indigo-400 transition-all relative overflow-hidden group">

                                                {{-- State 1: Belum Ada File --}}
                                                <template x-if="!line.recieptPreview && !line.recieptFileName">
                                                    <div class="flex flex-col items-center justify-center p-2 text-center">
                                                        <div
                                                            class="p-1 rounded-full bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 mb-0.5 group-hover:scale-110 transition-transform">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                            </svg>
                                                        </div>
                                                        <p
                                                            class="text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                                                            <span class="text-indigo-600 dark:text-indigo-400">Klik untuk
                                                                unggah</span> bukti
                                                        </p>
                                                        <p class="text-[9px] text-slate-500 dark:text-slate-400">JPG, PNG,
                                                            PDF (Maks. 2MB)</p>
                                                    </div>
                                                </template>

                                                {{-- State 2: Preview Gambar --}}
                                                <template x-if="line.recieptPreview">
                                                    <div
                                                        class="relative w-full h-full p-1 flex items-center justify-center">
                                                        <img :src="line.recieptPreview"
                                                            class="max-h-full max-w-full object-contain rounded-lg shadow-xs"
                                                            alt="Preview Bukti">
                                                    </div>
                                                </template>

                                                {{-- State 3: Tampilan Non-Gambar (PDF) --}}
                                                <template x-if="!line.recieptPreview && line.recieptFileName">
                                                    <div class="flex flex-col items-center justify-center p-1 text-center">
                                                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 truncate max-w-[180px]"
                                                            x-text="line.recieptFileName"></p>
                                                    </div>
                                                </template>

                                                <input :id="`receipt_file_${cardIndex}_${lineIndex}`"
                                                    :name="`items[${cardIndex}][expense_lines][${lineIndex}][receipt_file]`"
                                                    type="file" class="hidden" accept="image/*,.pdf"
                                                    @change="handleFileChange(cardIndex, lineIndex, $event)" />
                                            </label>
                                        </div>

                                        <template x-if="line.recieptFileName">
                                            <div
                                                class="flex items-center justify-between p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px]">
                                                <span class="text-slate-700 dark:text-slate-300 font-medium truncate"
                                                    x-text="line.recieptFileName"></span>
                                                <button type="button" @click="removeFile(cardIndex, lineIndex)"
                                                    class="text-rose-500 font-semibold cursor-pointer">Hapus</button>
                                            </div>
                                        </template>
                                    </div>

                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- CARD FOOTER: SUBTOTAL PER CARD --}}
                    <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                        <div class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                            Subtotal Transaksi Card #<span x-text="cardIndex + 1"></span>:
                            <span class="font-bold text-slate-900 dark:text-slate-100 ml-1"
                                x-text="'Rp ' + formatNumber(getCardTotal(cardIndex))"></span>
                        </div>
                    </div>

                </div>
            </template>

            {{-- BOTTOM SUMMARY & SUBMIT CARD (RINGKASAN PALING BAWAH) --}}
            <div
                class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-6 w-full sm:w-auto justify-between sm:justify-start">
                    <div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">Total Card
                            Transaksi</span>
                        <span class="text-sm font-bold text-slate-900 dark:text-white"
                            x-text="`${items.length} Card`"></span>
                    </div>
                    <div class="h-8 w-px bg-slate-200 dark:bg-slate-800 hidden sm:block"></div>
                    <div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">Total Akumulasi
                            Pengeluaran</span>
                        <span class="text-base font-black text-rose-600 dark:text-rose-400"
                            x-text="'- Rp ' + formatNumber(grandTotal)"></span>
                    </div>
                </div>

                <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                    <button type="button" @click="addRow()"
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-semibold transition-all cursor-pointer">
                        + Tambah Card Transaksi
                    </button>
                    <button type="submit"
                        class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-semibold shadow-md shadow-indigo-600/20 transition-all cursor-pointer inline-flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Simpan Semua Transaksi
                    </button>
                </div>
            </div>

        </form>
    </div>

    {{-- SCRIPTS ALPINE.JS --}}
    @push('scripts')
        <script>
            function bulkExpenseForm(cashCoas = [], subPeriods = [], expenseCoas = []) {
                return {
                    defaultCashCoas: cashCoas,
                    defaultSubPeriods: subPeriods,
                    defaultExpenseCoas: expenseCoas,
                    items: [],

                    init() {
                        this.addRow();
                    },

                    get TodayDate() {
                        return new Date().toISOString().split('T')[0];
                    },

                    addRow() {
                        const defaultSubPeriodId = this.defaultSubPeriods.length > 0 ? this.defaultSubPeriods[0].id : '';
                        const defaultCashId = this.defaultCashCoas.length > 0 ? this.defaultCashCoas[0].coa_id : '';

                        this.items.push({
                            id: Date.now() + Math.random(),
                            sub_period_id: defaultSubPeriodId,
                            transaction_date: this.TodayDate,
                            cash_coa_id: defaultCashId,
                            expense_lines: [{
                                id: Date.now() + Math.random(),
                                expense_coa_id: '',
                                amount: 0,
                                display_amount: '',
                                description: '',
                                recieptPreview: null,
                                recieptFileName: ''
                            }]
                        });
                    },

                    duplicateRow(cardIndex) {
                        const target = this.items[cardIndex];
                        const clonedLines = target.expense_lines.map(line => ({
                            id: Date.now() + Math.random(),
                            expense_coa_id: line.expense_coa_id,
                            amount: line.amount,
                            display_amount: line.display_amount,
                            description: line.description,
                            recieptPreview: null,
                            recieptFileName: ''
                        }));

                        this.items.splice(cardIndex + 1, 0, {
                            id: Date.now() + Math.random(),
                            sub_period_id: target.sub_period_id,
                            transaction_date: target.transaction_date,
                            cash_coa_id: target.cash_coa_id,
                            expense_lines: clonedLines
                        });
                    },

                    removeRow(cardIndex) {
                        if (this.items.length > 1) {
                            this.items.splice(cardIndex, 1);
                        }
                    },

                    addExpenseLine(cardIndex) {
                        this.items[cardIndex].expense_lines.push({
                            id: Date.now() + Math.random(),
                            expense_coa_id: '',
                            amount: 0,
                            display_amount: '',
                            description: '',
                            recieptPreview: null,
                            recieptFileName: ''
                        });
                    },

                    removeExpenseLine(cardIndex, lineIndex) {
                        if (this.items[cardIndex].expense_lines.length > 1) {
                            this.items[cardIndex].expense_lines.splice(lineIndex, 1);
                        }
                    },

                    getItemBalance(coaId) {
                        if (!coaId) return 0;
                        const found = this.defaultCashCoas.find(
                            item => String(item.coa_id) === String(coaId)
                        );
                        return found ? Number(found.remaining_balance) : 0;
                    },

                    handleFileChange(cardIndex, lineIndex, event) {
                        const file = event.target.files[0];
                        if (file) {
                            const line = this.items[cardIndex].expense_lines[lineIndex];
                            line.recieptFileName = file.name;

                            if (file.type.startsWith('image/')) {
                                const reader = new FileReader();
                                reader.onload = (e) => {
                                    line.recieptPreview = e.result;
                                };
                                reader.readAsDataURL(file);
                            } else {
                                line.recieptPreview = null;
                            }
                        }
                    },

                    removeFile(cardIndex, lineIndex) {
                        const line = this.items[cardIndex].expense_lines[lineIndex];
                        line.recieptFileName = '';
                        line.recieptPreview = null;

                        const fileInput = document.getElementById(`receipt_file_${cardIndex}_${lineIndex}`);
                        if (fileInput) {
                            fileInput.value = '';
                        }
                    },

                    formatAmount(cardIndex, lineIndex, event) {
                        const raw = String(event.target.value).replace(/\D/g, '');
                        const numeric = raw ? Number(raw) : 0;
                        const line = this.items[cardIndex].expense_lines[lineIndex];

                        line.amount = numeric;
                        const formatted = raw ? 'Rp ' + this.formatNumber(numeric) : '';
                        line.display_amount = formatted;
                        event.target.value = formatted;
                    },

                    formatNumber(value) {
                        return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
                    },

                    getCardTotal(cardIndex) {
                        return this.items[cardIndex].expense_lines.reduce((sum, line) => sum + (Number(line.amount) || 0), 0);
                    },

                    get grandTotal() {
                        return this.items.reduce((total, card) => {
                            return total + card.expense_lines.reduce((subTotal, line) => subTotal + (Number(line
                                .amount) || 0), 0);
                        }, 0);
                    }
                }
            }
        </script>
    @endpush
@endsection
