<?php

namespace App\Http\Requests;

use App\Support\NomorWhatsapp;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** FR-01 (tambah) dan FR-06 (ubah profil) anggota. */
class AnggotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->adalahAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nomor_whatsapp' => NomorWhatsapp::normalisasi($this->input('nomor_whatsapp')),
            'email' => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
        ]);
    }

    public function rules(): array
    {
        $idAnggota = $this->route('anggota'); // null saat tambah

        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email:rfc', 'max:100',
                Rule::unique('pengguna', 'email')->ignore($idAnggota, 'id_pengguna'),
            ],
            'nomor_whatsapp' => ['required', 'regex:/^62[0-9]{8,13}$/'],
            'tanggal_lahir' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'nomor_whatsapp.regex' => 'Nomor WhatsApp tidak valid. Gunakan format 62xxxxxxxxxx (contoh: 081234567890 atau 6281234567890).',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
            'tanggal_lahir.date' => 'Tanggal lahir tidak valid.',
            'jenis_kelamin.in' => 'Jenis kelamin harus Laki-laki atau Perempuan.',
            'max' => ':attribute terlalu panjang (maksimal :max karakter).',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'Nama',
            'email' => 'Email',
            'nomor_whatsapp' => 'Nomor WhatsApp',
            'tanggal_lahir' => 'Tanggal lahir',
            'jenis_kelamin' => 'Jenis kelamin',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        // Saat gagal pada mode ubah, kembali ke formulir ubah (bukan formulir tambah).
        if ($this->route('anggota')) {
            $this->redirect = route('admin.anggota.index', ['ubah' => $this->route('anggota')]);
        }

        parent::failedValidation($validator);
    }
}
