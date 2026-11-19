@extends('layouts.app')

@section('title', 'Input Massal Transaksi Penerimaan')

@section('content')

    {{-- HEADER & BREADCRUMB --}}
    <x-common.page-breadcrumb defaultTitle="Bulk Transaksi Penerimaan" pageTitle="Input Massal Penerimaan"
        pageDescription="Catat beberapa transaksi penerimaan dengan tanggal dan akun berbeda secara efisien"
        pageIcon="transaction" parentTitle="Transaksi Penerimaan" :parentRoute="route('user.transactions.incomes.index')" currentTitle="Input Massal" />

    <div class="mb-5 flex items-center justify-between">
        <a href="{{ route('user.transactions.incomes.index') }}">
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

    {{-- MAIN FORM CONTAINER --}}
    <div class="max-w-5xl mx-auto pb-12" x-data="bulkIncomeForm(@js($cashCoas), @js($subPeriods), @js($incomeCoas))" x-init="init()">
        <form action="{{ route('user.transactions.incomes.store-bulk') }}" method="POST" enctype="multipart/form-data"
            class="space-y-5">
            @csrf
            <input type="hidden" name="period_id" value="{{ $selectedPeriodId }}">

            {{-- HEADER CONTROL BAR --}}
            <div
                class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Entri Massal Penerimaan</h3>
                </div>
                <button type="button" @click="addRow()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:hover:bg-emerald-900/80 dark:text-emerald-400 rounded-xl text-xs font-semibold transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah Baris
                </button>
            </div>

            {{-- MINIMALIST DYNAMIC TRANSACTION CARDS --}}
            <template x-for="(item, index) in items" :key="item.id">
                <div
                    class="p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs space-y-4">

                    {{-- CARD HEADER --}}
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                        <div class="flex items-center gap-2">
                            <span
                                class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-emerald-100 text-emerald-700 dark:bg-emerald-950/80 dark:text-emerald-400 text-xs font-bold"
                                x-text="`#${index + 1}`"></span>
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200"
                                x-text="item.description ? item.description : 'Transaksi Baru'"></span>
                        </div>

                        <div class="flex items-center gap-2">
                            {{-- DUPLIKASI --}}
                            <button type="button" @click="duplicateRow(index)" title="Salin data baris ini"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-[11px] font-medium text-slate-600 dark:text-slate-300 hover:border-emerald-400 hover:text-emerald-600 transition-colors cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                Duplikasi
                            </button>

                            {{-- HAPUS --}}
                            <button type="button" @click="removeRow(index)" x-show="items.length > 1"
                                title="Hapus baris ini"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-rose-200 dark:border-rose-900/40 bg-rose-50 dark:bg-rose-950/30 text-[11px] font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-100 transition-colors cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                Hapus
                            </button>
                        </div>
                    </div>

                    {{-- GRID 1: PERIODE, TANGGAL, AKUN KAS --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        {{-- Sub Periode --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                Sub Periode <span class="text-rose-500">*</span>
                            </label>
                            <select :name="`items[${index}][sub_period_id]`" x-model="item.sub_period_id"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500 shadow-xs"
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
                            <input type="date" :name="`items[${index}][transaction_date]`"
                                x-model="item.transaction_date"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500 shadow-xs"
                                required>
                        </div>

                        {{-- Akun Kas Penerima & Saldo --}}
                        <div class="space-y-1">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                    Akun Kas Penerima <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400"
                                    x-text="'Saldo: Rp ' + formatNumber(getItemBalance(item.coa_id))"></span>
                            </div>
                            <select :name="`items[${index}][coa_id]`" x-model="item.coa_id"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500 shadow-xs"
                                required>
                                <option value="">-- Pilih Akun Kas --</option>
                                <template x-for="c in defaultCashCoas" :key="c.coa_id">
                                    <option :value="c.coa_id" x-text="`${c.coa_code} - ${c.coa_name}`"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    {{-- GRID 2: SUMBER, NOMINAL, DESKRIPSI --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        {{-- Akun Sumber --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                Akun Sumber Penerimaan <span class="text-rose-500">*</span>
                            </label>
                            <select :name="`items[${index}][income_coa_id]`" x-model="item.income_coa_id"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500 shadow-xs"
                                required>
                                <option value="">-- Pilih Akun Penerimaan --</option>
                                <template x-for="inc in defaultIncomeCoas" :key="inc.id">
                                    <option :value="inc.id" x-text="`${inc.code} - ${inc.name}`"></option>
                                </template>
                            </select>
                        </div>

                        {{-- Nominal --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                Nominal Penerimaan <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" placeholder="Rp 0" :value="item.display_amount"
                                @input="formatAmount(index, $event)"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500 font-medium shadow-xs"
                                required>
                            <input type="hidden" :name="`items[${index}][amount]`" :value="item.amount">
                        </div>

                        {{-- Deskripsi --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                                Deskripsi Transaksi <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" :name="`items[${index}][description]`" x-model="item.description"
                                placeholder="Penjelasan detail transaksi..."
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500 shadow-xs"
                                required>
                        </div>
                    </div>

                    {{-- GRID 3: BUKTI TRANSAKSI (DROPZONE MINIMALIS VIEW CREATE) --}}
                    <div class="space-y-1.5 pt-1">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                            Bukti Transaksi <span class="text-xs text-slate-400 font-normal">(Opsional)</span>
                        </label>

                        <div class="flex items-center justify-center w-full">
                            <label :for="`receipt_file_${index}`"
                                class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl cursor-pointer bg-slate-50/50 dark:bg-slate-800/40 hover:bg-slate-100/80 dark:hover:bg-slate-800 hover:border-emerald-500 dark:hover:border-emerald-400 transition-all relative overflow-hidden group">

                                {{-- State 1: Belum Ada File --}}
                                <template x-if="!item.recieptPreview && !item.recieptFileName">
                                    <div class="flex flex-col items-center justify-center p-2 text-center">
                                        <div
                                            class="p-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 mb-1 group-hover:scale-110 transition-transform">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                            <span class="text-emerald-600 dark:text-emerald-400">Klik untuk unggah</span>
                                            bukti
                                        </p>
                                        <p class="text-[10px] text-slate-500 dark:text-slate-400">JPG, PNG, PDF (Maks. 2MB)
                                        </p>
                                    </div>
                                </template>

                                {{-- State 2: Preview Gambar --}}
                                <template x-if="item.recieptPreview">
                                    <div class="relative w-full h-full p-1 flex items-center justify-center">
                                        <img :src="item.recieptPreview"
                                            class="max-h-full max-w-full object-contain rounded-lg shadow-xs"
                                            alt="Preview Bukti">
                                    </div>
                                </template>

                                {{-- State 3: Tampilan Non-Gambar (PDF) --}}
                                <template x-if="!item.recieptPreview && item.recieptFileName">
                                    <div class="flex flex-col items-center justify-center p-2 text-center">
                                        <div
                                            class="p-1.5 rounded-full bg-slate-100 dark:bg-slate-700 text-emerald-600 dark:text-emerald-400 mb-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 truncate max-w-[200px]"
                                            x-text="item.recieptFileName"></p>
                                    </div>
                                </template>

                                <input :id="`receipt_file_${index}`" :name="`items[${index}][receipt_file]`"
                                    type="file" class="hidden" accept="image/*,.pdf"
                                    @change="handleFileChange(index, $event)" />
                            </label>
                        </div>

                        {{-- File Info Badge & Hapus Button --}}
                        <template x-if="item.recieptFileName">
                            <div
                                class="flex items-center justify-between p-2 rounded-xl bg-slate-100/80 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs mt-1.5">
                                <div class="flex items-center gap-1.5 truncate pr-2">
                                    <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span class="text-slate-700 dark:text-slate-300 font-medium truncate text-[11px]"
                                        x-text="item.recieptFileName"></span>
                                </div>
                                <button type="button" @click="removeFile(index)"
                                    class="text-rose-500 hover:text-rose-700 dark:hover:text-rose-400 font-semibold transition-colors shrink-0 flex items-center gap-1 cursor-pointer text-[11px]">
                                    Hapus
                                </button>
                            </div>
                        </template>
                    </div>

                </div>
            </template>

            {{-- BOTTOM SUMMARY & SUBMIT CARD --}}
            <div
                class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-6 w-full sm:w-auto justify-between sm:justify-start">
                    <div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">Total Transaksi</span>
                        <span class="text-sm font-bold text-slate-900 dark:text-white"
                            x-text="`${items.length} Baris`"></span>
                    </div>
                    <div class="h-8 w-px bg-slate-200 dark:bg-slate-800 hidden sm:block"></div>
                    <div>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block">Total Nominal
                            Bulk</span>
                        <span class="text-base font-black text-emerald-600 dark:text-emerald-400"
                            x-text="'Rp ' + formatNumber(grandTotal)"></span>
                    </div>
                </div>

                <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                    <button type="button" @click="addRow()"
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-semibold transition-all cursor-pointer">
                        + Tambah Baris
                    </button>
                    <button type="submit"
                        class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-md shadow-emerald-600/20 transition-all cursor-pointer inline-flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Simpan Semua Transaksi
                    </button>
                </div>
            </div>

        </form>
    </div>

    {{-- SCRIPTS --}}
    @push('scripts')
        <script>
            function bulkIncomeForm(cashCoas = [], subPeriods = [], incomeCoas = []) {
                return {
                    defaultCashCoas: cashCoas,
                    defaultSubPeriods: subPeriods,
                    defaultIncomeCoas: incomeCoas,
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
                            coa_id: defaultCashId,
                            income_coa_id: '',
                            amount: 0,
                            display_amount: '',
                            description: '',
                            recieptPreview: null,
                            recieptFileName: ''
                        });
                    },

                    duplicateRow(index) {
                        const target = this.items[index];
                        this.items.splice(index + 1, 0, {
                            id: Date.now() + Math.random(),
                            sub_period_id: target.sub_period_id,
                            transaction_date: target.transaction_date,
                            coa_id: target.coa_id,
                            income_coa_id: target.income_coa_id,
                            amount: target.amount,
                            display_amount: target.display_amount,
                            description: target.description,
                            recieptPreview: null,
                            recieptFileName: ''
                        });
                    },

                    removeRow(index) {
                        if (this.items.length > 1) {
                            this.items.splice(index, 1);
                        }
                    },

                    getItemBalance(coaId) {
                        if (!coaId) return 0;
                        const found = this.defaultCashCoas.find(
                            item => String(item.coa_id) === String(coaId)
                        );
                        return found ? Number(found.remaining_balance) : 0;
                    },

                    handleFileChange(index, event) {
                        const file = event.target.files[0];
                        if (file) {
                            this.items[index].recieptFileName = file.name;

                            if (file.type.startsWith('image/')) {
                                const reader = new FileReader();
                                reader.onload = (e) => {
                                    this.items[index].recieptPreview = e.target.result;
                                };
                                reader.readAsDataURL(file);
                            } else {
                                this.items[index].recieptPreview = null;
                            }
                        }
                    },

                    removeFile(index) {
                        this.items[index].recieptFileName = '';
                        this.items[index].recieptPreview = null;

                        const fileInput = document.getElementById(`receipt_file_${index}`);
                        if (fileInput) {
                            fileInput.value = '';
                        }
                    },

                    formatAmount(index, event) {
                        const raw = String(event.target.value).replace(/\D/g, '');
                        const numeric = raw ? Number(raw) : 0;
                        this.items[index].amount = numeric;
                        const formatted = raw ? 'Rp ' + this.formatNumber(numeric) : '';
                        this.items[index].display_amount = formatted;
                        event.target.value = formatted;
                    },

                    formatNumber(value) {
                        return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
                    },

                    get grandTotal() {
                        return this.items.reduce((sum, item) => sum + (Number(item.amount) || 0), 0);
                    }
                }
            }
        </script>
    @endpush
@endsection
