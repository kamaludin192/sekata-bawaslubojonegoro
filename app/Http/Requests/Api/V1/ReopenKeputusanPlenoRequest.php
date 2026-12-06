<?php

namespace App\Http\Requests\Api\V1;

use App\Models\KeputusanPleno;
use Illuminate\Foundation\Http\FormRequest;

class ReopenKeputusanPlenoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var KeputusanPleno|null $pleno */
        $pleno = $this->route('pleno');

        return $actor !== null
            && $pleno instanceof KeputusanPleno
            && $actor->can('reopen', $pleno);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }
}
