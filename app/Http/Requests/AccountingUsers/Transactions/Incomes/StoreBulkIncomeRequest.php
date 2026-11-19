<?php

namespace App\Http\Requests\AccountingUsers\Transactions\Incomes;

use Illuminate\Foundation\Http\FormRequest;

class StoreBulkIncomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period_id' => 'required|exists:periods,id',
            'items' => 'required|array|min:1',
            'items.*.sub_period_id' => 'required|exists:sub_periods,id',
            'items.*.transaction_date' => 'required|date',
            'items.*.coa_id' => 'required|exists:chart_of_accounts,id',
            'items.*.income_coa_id' => 'required|exists:chart_of_accounts,id',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.description' => 'required|string|max:255',
            'items.*.receipt_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'period_id.required' => 'Periode aktif tidak ditemukan.',
            'items.required' => 'Minimal harus memasukkan 1 baris transaksi.',
            'items.min' => 'Minimal harus memasukkan 1 baris transaksi.',
            'items.*.sub_period_id.required' => 'Sub Periode wajib dipilih di setiap baris.',
            'items.*.transaction_date.required' => 'Tanggal transaksi wajib diisi di setiap baris.',
            'items.*.coa_id.required' => 'Kas Penerima wajib dipilih di setiap baris.',
            'items.*.income_coa_id.required' => 'Akun Sumber Penerimaan wajib dipilih di setiap baris.',
            'items.*.amount.required' => 'Nominal wajib diisi.',
            'items.*.amount.min' => 'Nominal harus lebih besar dari 0.',
            'items.*.description.required' => 'Deskripsi transaksi wajib diisi.',
            'items.*.receipt_file.mimes' => 'Bukti transaksi harus berformat JPG, JPEG, PNG, atau PDF.',
            'items.*.receipt_file.max' => 'Ukuran bukti transaksi maksimal 2MB.',
        ];
    }
}
