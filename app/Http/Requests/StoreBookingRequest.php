<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->role->isBorrower();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isOrmawa = $this->user()?->role === Role::Ormawa;

        return [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'after:start'],
            'room' => ['nullable', 'string', 'exists:rooms,code'],
            'assets' => ['nullable', 'array'],
            'assets.*' => ['integer', 'exists:assets,id'],
            'stocks' => ['nullable', 'array'],
            'stocks.*' => ['nullable', 'integer', 'min:0', 'max:500'],
            'participants' => ['required', 'integer', 'min:1', 'max:1000'],
            'purpose' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'organization' => [$isOrmawa ? 'required' : 'nullable', 'string', 'max:120'],
            'letter' => [$isOrmawa ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'waitlist' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.after_or_equal' => 'Tanggal tidak boleh di masa lalu.',
            'end.after' => 'Jam selesai harus setelah jam mulai.',
            'participants.required' => 'Jumlah peserta wajib diisi.',
            'purpose.required' => 'Tujuan kegiatan wajib diisi.',
            'organization.required' => 'Nama ormawa/himpunan wajib diisi.',
            'letter.required' => 'Surat permohonan wajib diunggah untuk ormawa.',
            'letter.mimes' => 'Surat permohonan harus PDF, JPG, atau PNG.',
            'letter.max' => 'Ukuran surat maksimal 2 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->filled('room') && empty($this->input('assets')) && ! array_filter((array) $this->input('stocks'))) {
                    $validator->errors()->add('room', 'Pilih minimal satu ruang atau alat.');
                }
            },
        ];
    }

    /**
     * @return array<int, array{type: string, id: int, quantity?: int}>
     */
    public function items(): array
    {
        $items = [];
        if ($this->filled('room')) {
            $items[] = ['type' => 'ruang', 'id' => (int) Room::where('code', $this->input('room'))->value('id')];
        }
        foreach ((array) $this->input('assets', []) as $id) {
            $items[] = ['type' => 'aset', 'id' => (int) $id];
        }
        foreach (array_filter((array) $this->input('stocks', [])) as $id => $quantity) {
            $items[] = ['type' => 'stok', 'id' => (int) $id, 'quantity' => (int) $quantity];
        }

        return $items;
    }
}
