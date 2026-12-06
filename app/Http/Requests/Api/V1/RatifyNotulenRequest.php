<?php

namespace App\Http\Requests\Api\V1;

use App\Models\NotulenLembarPleno;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RatifyNotulenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var NotulenLembarPleno|null $notulen */
        $notulen = $this->route('notulen');

        return $actor !== null
            && $notulen instanceof NotulenLembarPleno
            && $actor->can('ratify', $notulen);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kode_pleno' => [
                'required',
                'string',
                'max:30',
                Rule::unique('keputusan_pleno', 'kode_pleno')->whereNull('deleted_at'),
            ],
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
