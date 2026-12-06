<?php

namespace App\Http\Requests\Api\V1;

use App\Models\KeputusanPleno;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKeputusanPlenoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && $actor->can('create', KeputusanPleno::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tahun_anggaran' => ['required', 'integer', 'exists:tahun_anggarans,tahun'],
            'kode_pleno' => [
                'required',
                'string',
                'max:30',
                Rule::unique('keputusan_pleno', 'kode_pleno')->whereNull('deleted_at'),
            ],
            'notulen_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('notulen_lembar_pleno', 'id')->whereNull('deleted_at'),
            ],
            'asal_usulan' => ['sometimes', 'nullable', 'string', 'max:160'],
            'nomor_sidang' => ['required', 'string', 'max:80'],
            'tanggal_rapat' => ['required', 'date'],
            'isi_keputusan' => ['required', 'string', 'max:5000'],
            'pelaksana_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('is_active', 1),
            ],
            'tenggat_waktu' => ['required', 'date'],
        ];
    }
}
