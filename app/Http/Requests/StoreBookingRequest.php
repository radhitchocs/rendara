<?php

namespace App\Http\Requests;

use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * NIK & nomor HP sering diketik berspasi atau bertanda hubung ("3578 0101 ...", "0812-3456-7890").
     */
    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'nik' => is_string($this->input('nik')) ? preg_replace('/[\s.\-]+/', '', $this->input('nik')) : null,
            'phone' => is_string($this->input('phone')) ? preg_replace('/[\s.\-()]+/', '', $this->input('phone')) : null,
        ], fn ($value) => $value !== null));
    }

    public function rules(): array
    {
        $vehicle = Vehicle::find($this->input('vehicle_id'));
        $isMotorcycle = $vehicle && $vehicle->isMotorcycle();

        return [
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'driver_id' => ['nullable', 'exists:drivers,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],

            // Customer Details
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?\d{9,15}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'nik' => ['required', 'digits:16'],
            'driver_license_no' => [
                'nullable',
                $isMotorcycle ? 'nullable' : 'required_without:driver_id',
                'string',
                'max:50',
            ],
            'address' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],

            // Honeypot anti-bot field
            'website_url_hp' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.required' => 'Silakan pilih kendaraan yang ingin disewa.',
            'start_date.required' => 'Tanggal pengambilan kendaraan wajib diisi.',
            'start_date.after_or_equal' => 'Tanggal pengambilan tidak boleh di masa lampau.',
            'end_date.required' => 'Tanggal pengembalian kendaraan wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal pengembalian harus sama atau setelah tanggal pengambilan.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor WhatsApp / HP aktif wajib diisi.',
            'nik.required' => 'Nomor Induk Kependudukan (NIK) wajib diisi.',
            'nik.digits' => 'NIK harus berupa 16 digit angka.',
            'phone.regex' => 'Nomor WhatsApp / HP tidak valid. Contoh: 081234567890.',
            'driver_license_no.required_without' => 'Nomor SIM A wajib diisi jika Anda memilih sewa tanpa sopir (lepas kunci).',
            'address.required' => 'Alamat lengkap KTP atau domisili wajib diisi.',
        ];
    }
}
