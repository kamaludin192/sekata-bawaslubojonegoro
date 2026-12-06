<?php

namespace App\Http\Requests\Api\V1;

use App\Models\KeputusanPleno;
use Illuminate\Foundation\Http\FormRequest;

class UploadBuktiPlenoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var KeputusanPleno|null $pleno */
        $pleno = $this->route('pleno');

        return $actor !== null
            && $pleno instanceof KeputusanPleno
            && $actor->can('uploadBukti', $pleno);
    }

    /**
     * Size is enforced here for a fast 422; the sniffed-MIME and
     * double-extension rules are enforced authoritatively inside
     * LocalPrivateBuktiStorage via finfo.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:10240'],
        ];
    }
}
