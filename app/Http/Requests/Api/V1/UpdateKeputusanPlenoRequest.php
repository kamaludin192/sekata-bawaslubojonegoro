<?php

namespace App\Http\Requests\Api\V1;

use App\Models\KeputusanPleno;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKeputusanPlenoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var KeputusanPleno|null $pleno */
        $pleno = $this->route('pleno');

        return $actor !== null
            && $pleno instanceof KeputusanPleno
            && $actor->can('update', $pleno);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var KeputusanPleno|null $pleno */
        $pleno = $this->route('pleno');

        return [
            'kode_pleno' => [
                'required',
                'string',
                'max:30',
                Rule::unique('keputusan_pleno', 'kode_pleno')
                    ->ignore($pleno?->id)
                    ->whereNull('deleted_at'),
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
