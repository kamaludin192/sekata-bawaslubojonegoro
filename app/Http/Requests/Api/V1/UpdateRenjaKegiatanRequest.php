<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\KelompokAnggaran;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use App\Models\RenjaKegiatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRenjaKegiatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $renja = $this->route('renja');

        return $actor !== null
            && $renja instanceof RenjaKegiatan
            && $actor->can('update', $renja);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var RenjaKegiatan|null $renja */
        $renja = $this->route('renja');

        return [
            'program_id' => [
                'nullable',
                'integer',
                Rule::exists('program_kerja', 'id')->whereNull('deleted_at'),
            ],
            'kode_kegiatan' => [
                'required',
                'string',
                'max:30',
                Rule::unique('renja_kegiatan', 'kode_kegiatan')
                    ->ignore($renja?->id)
                    ->whereNull('deleted_at'),
            ],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'kelompok_anggaran' => ['required', Rule::enum(KelompokAnggaran::class)],
            'tipe_kegiatan' => ['required', 'string', 'max:100'],
            'tanggal_kegiatan' => ['nullable', 'date_format:Y-m-d'],
            'tahap_pencairan' => ['required', Rule::enum(TahapPencairan::class)],
            'status_kegiatan' => ['required', Rule::enum(RenjaStatus::class)],
            // Explicit budget lock against mass-assignment on Edit RENJA.
            'pagu' => ['prohibited'],
            'pagu_semula' => ['prohibited'],
            'serapan' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pagu.prohibited' => 'Perubahan pagu hanya dapat diproses melalui Revisi POK.',
            'pagu_semula.prohibited' => 'Kolom pagu_semula terkunci dan tidak dapat diubah.',
            'serapan.prohibited' => 'Pembaruan nominal serapan wajib melalui menu Kontrol Realisasi.',
        ];
    }
}
