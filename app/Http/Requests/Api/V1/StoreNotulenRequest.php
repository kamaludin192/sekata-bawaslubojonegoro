<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\StatusLembar;
use App\Models\NotulenLembarPleno;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNotulenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && $actor->can('create', NotulenLembarPleno::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tahun_anggaran' => ['required', 'integer', 'exists:tahun_anggarans,tahun'],
            'kode_butir' => [
                'required',
                'string',
                'max:30',
                Rule::unique('notulen_lembar_pleno', 'kode_butir')->whereNull('deleted_at'),
            ],
            'nomor_lembar' => ['required', 'string', 'max:80'],
            'tanggal_catat' => ['required', 'date'],
            'pengusul_nama' => ['required', 'string', 'max:120'],
            'jabatan_pengusul' => ['required', 'string', 'max:120'],
            'pokok_bahasan' => ['required', 'string', 'max:255'],
            'catatan_notulen' => ['required', 'string', 'max:5000'],
            'status_lembar' => [
                'sometimes',
                'nullable',
                Rule::in([StatusLembar::DicatatNotulen->value, StatusLembar::TerhimpunLembarPleno->value]),
            ],
        ];
    }
}
