<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\StatusLembar;
use App\Models\NotulenLembarPleno;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNotulenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var NotulenLembarPleno|null $notulen */
        $notulen = $this->route('notulen');

        return $actor !== null
            && $notulen instanceof NotulenLembarPleno
            && $actor->can('update', $notulen);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var NotulenLembarPleno|null $notulen */
        $notulen = $this->route('notulen');

        return [
            'kode_butir' => [
                'required',
                'string',
                'max:30',
                Rule::unique('notulen_lembar_pleno', 'kode_butir')
                    ->ignore($notulen?->id)
                    ->whereNull('deleted_at'),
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
