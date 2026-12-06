<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Nominal gaya Indonesia → bilangan bulat: "350.000", "Rp 350.000,00", dan "350000.00" → "350000".
     * Titik/koma diikuti tepat 1–2 digit di akhir dianggap sen dan dibuang; selain itu pemisah ribuan.
     */
    protected function prepareForValidation(): void
    {
        $amount = $this->input('amount');

        if (is_string($amount) || is_numeric($amount)) {
            $amount = preg_replace('/[.,]\d{1,2}$/', '', trim((string) $amount));
            $this->merge(['amount' => preg_replace('/\D+/', '', $amount)]);
        }
    }

    public function rules(): array
    {
        return [
            'sender_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1'],
            'proof_file' => ['required', 'file', 'mimes:jpeg,jpg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'sender_name.required' => 'Nama pemilik rekening pengirim wajib diisi.',
            'amount.required' => 'Nominal yang ditransfer wajib diisi.',
            'amount.integer' => 'Nominal transfer harus berupa angka, contoh: 350.000.',
            'amount.min' => 'Nominal transfer minimal Rp 1.',
            'proof_file.required' => 'File bukti transfer struk / mutasi bank wajib diunggah.',
            'proof_file.mimes' => 'Format file bukti transfer harus berupa gambar JPG, JPEG, atau PNG.',
            'proof_file.max' => 'Ukuran file bukti transfer maksimal 2 MB (2.048 KB).',
        ];
    }
}
