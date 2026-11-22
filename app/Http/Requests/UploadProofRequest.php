<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sender_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'proof_file' => ['required', 'file', 'mimes:jpeg,jpg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'sender_name.required' => 'Nama pemilik rekening pengirim wajib diisi.',
            'amount.required' => 'Nominal yang ditransfer wajib diisi.',
            'amount.min' => 'Nominal transfer minimal Rp 1.',
            'proof_file.required' => 'File bukti transfer struk / mutasi bank wajib diunggah.',
            'proof_file.mimes' => 'Format file bukti transfer harus berupa gambar JPG, JPEG, atau PNG.',
            'proof_file.max' => 'Ukuran file bukti transfer maksimal 2 MB (2.048 KB).',
        ];
    }
}
