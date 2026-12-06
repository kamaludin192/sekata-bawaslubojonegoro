<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\StatusPleno;
use App\Models\KeputusanPleno;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportPlenoProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var KeputusanPleno|null $pleno */
        $pleno = $this->route('pleno');

        return $actor !== null
            && $pleno instanceof KeputusanPleno
            && $actor->can('reportProgress', $pleno);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status_tindak_lanjut' => ['required', Rule::enum(StatusPleno::class)],
            'catatan_penyelesaian' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
