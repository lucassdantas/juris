<?php

namespace App\Http\Requests\Documents;

use App\Rules\SafeUpload;
use App\Support\Documents\AllowedUploads;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A new version of an existing document. Same file checks as the first upload —
 * the second version is no more trusted than the first.
 */
class StoreDocumentVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('document'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:'.AllowedUploads::MAX_KILOBYTES,
                'mimetypes:'.implode(',', AllowedUploads::mimeTypes()),
                'extensions:'.implode(',', AllowedUploads::extensions()),
                new SafeUpload,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Escolha um arquivo para enviar.',
            'file.max' => 'O arquivo passa do limite de 20 MB.',
            'file.mimetypes' => 'Tipo de arquivo não permitido. Aceitos: '.AllowedUploads::extensionsLabel().'.',
            'file.extensions' => 'Tipo de arquivo não permitido. Aceitos: '.AllowedUploads::extensionsLabel().'.',
        ];
    }
}
