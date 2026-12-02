<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TahunAnggaranStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTahunAnggaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $ta = $this->route('tahunAnggaran');

        return $actor !== null
            && $ta instanceof \App\Models\TahunAnggaran
            && $actor->can('update', $ta);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:60'],
            'status' => ['required', Rule::enum(TahunAnggaranStatus::class)],
        ];
    }
}
