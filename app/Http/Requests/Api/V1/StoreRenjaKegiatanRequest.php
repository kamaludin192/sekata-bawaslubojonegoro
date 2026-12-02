<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\KelompokAnggaran;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use App\Models\RenjaKegiatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRenjaKegiatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && $actor->can('create', RenjaKegiatan::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tahun_anggaran' => ['required', 'integer', 'exists:tahun_anggarans,tahun'],
            'program_id' => [
                'nullable',
                'integer',
                Rule::exists('program_kerja', 'id')->whereNull('deleted_at'),
            ],
            'kode_kegiatan' => [
                'required',
                'string',
                'max:30',
                Rule::unique('renja_kegiatan', 'kode_kegiatan')->whereNull('deleted_at'),
            ],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'kelompok_anggaran' => ['required', Rule::enum(KelompokAnggaran::class)],
            'tipe_kegiatan' => ['required', 'string', 'max:100'],
            'tanggal_kegiatan' => ['nullable', 'date_format:Y-m-d'],
            'pagu' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
            'serapan' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
            'tahap_pencairan' => ['required', Rule::enum(TahapPencairan::class)],
            'status_kegiatan' => ['required', Rule::enum(RenjaStatus::class)],
        ];
    }
}
