<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi FR-08 (tambah) dan FR-09 (ubah). Saat ubah, anggota tidak dapat diganti. */
class PemeriksaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->adalahAdmin() ?? false;
    }

    private function modeUbah(): bool
    {
        return $this->route('pemeriksaan') !== null;
    }

    protected function prepareForValidation(): void
    {
        // Terima koma desimal (70,5) maupun titik (70.5).
        $data = [];
        foreach (array_keys(config('pemeriksaan.parameter')) as $kolom) {
            $nilai = $this->input($kolom);
            if (is_string($nilai)) {
                $data[$kolom] = str_replace(',', '.', trim($nilai));
            }
        }
        $this->merge($data);
    }

    public function rules(): array
    {
        $rules = [
            'tanggal_pemeriksaan' => ['required', 'date', 'before_or_equal:today', 'after:2000-01-01'],
        ];

        if (! $this->modeUbah()) {
            $idKomunitas = $this->user()->komunitasDikelola?->id_komunitas;

            $rules['id_anggota'] = [
                'required',
                // anggota harus berada di komunitas admin ...
                Rule::exists('anggota', 'id_pengguna')->where('id_komunitas', $idKomunitas),
                // ... dan akunnya aktif (prakondisi UC-06)
                Rule::exists('pengguna', 'id_pengguna')->where('peran', 'anggota')->where('status_aktif', 1),
            ];
        }

        foreach (config('pemeriksaan.parameter') as $kolom => $m) {
            $rules[$kolom] = $m['langkah'] < 1
                ? ['required', 'numeric', 'decimal:0,1', "between:{$m['min']},{$m['max']}"]
                : ['required', 'integer', "between:{$m['min']},{$m['max']}"];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'decimal' => ':attribute maksimal 1 angka di belakang koma.',
            'between.numeric' => ':attribute harus antara :min dan :max.',
            'tanggal_pemeriksaan.before_or_equal' => 'Tanggal pemeriksaan tidak boleh di masa depan.',
            'tanggal_pemeriksaan.after' => 'Tanggal pemeriksaan tidak valid.',
            'id_anggota.exists' => 'Anggota tidak ditemukan atau akunnya nonaktif.',
        ];
    }

    public function attributes(): array
    {
        $atribut = [
            'tanggal_pemeriksaan' => 'Tanggal pemeriksaan',
            'id_anggota' => 'Anggota',
        ];
        foreach (config('pemeriksaan.parameter') as $kolom => $m) {
            $atribut[$kolom] = $m['label'];
        }

        return $atribut;
    }

    protected function failedValidation(Validator $validator): void
    {
        // Gagal saat ubah → kembali ke formulir ubah; isian tidak hilang (alur eksepsi 7a).
        if ($this->modeUbah()) {
            $this->redirect = route('admin.pemeriksaan.index', ['ubah' => $this->route('pemeriksaan')]);
        }

        parent::failedValidation($validator);
    }
}