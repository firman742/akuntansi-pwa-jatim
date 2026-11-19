<?php

namespace App\Http\Requests\AccountingUsers\Transactions\Expenses;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBulkExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period_id' => ['required', 'exists:periods,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sub_period_id' => [
                'required',
                'exists:sub_periods,id',
                Rule::exists('sub_periods', 'id')->where(function ($query) {
                    $query->where('period_id', $this->input('period_id'));
                }),
            ],
            'items.*.transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'items.*.cash_coa_id' => ['required', 'exists:chart_of_accounts,id'],

            // Validation untuk Rincian Akun Pengeluaran (Multi Line inside Card)
            'items.*.expense_lines' => ['required', 'array', 'min:1'],
            'items.*.expense_lines.*.expense_coa_id' => ['required', 'exists:chart_of_accounts,id'],
            'items.*.expense_lines.*.amount' => ['required', 'numeric', 'min:0.01'],
            'items.*.expense_lines.*.description' => ['required', 'string', 'max:255'],
            'items.*.expense_lines.*.receipt_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'period_id.required' => 'Periode aktif tidak ditemukan.',
            'items.required' => 'Minimal harus ada 1 transaksi pengeluaran.',
            'items.*.sub_period_id.required' => 'Sub periode wajib dipilih.',
            'items.*.transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'items.*.cash_coa_id.required' => 'Sumber kas wajib dipilih.',
            'items.*.expense_lines.required' => 'Setidaknya harus ada satu rincian item pengeluaran.',
            'items.*.expense_lines.*.expense_coa_id.required' => 'Akun pengeluaran wajib dipilih.',
            'items.*.expense_lines.*.amount.required' => 'Nominal pengeluaran wajib diisi.',
            'items.*.expense_lines.*.amount.min' => 'Nominal minimal Rp 0,01.',
            'items.*.expense_lines.*.description.required' => 'Keterangan detail wajib diisi.',
            'items.*.expense_lines.*.receipt_file.mimes' => 'Format file bukti harus JPG, PNG, atau PDF.',
            'items.*.expense_lines.*.receipt_file.max' => 'Ukuran file bukti maksimal 2MB.',
        ];
    }
}
