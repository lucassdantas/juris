<?php

namespace App\Http\Requests\Documents;

use App\Models\Document;
use App\Rules\SafeUpload;
use App\Support\Documents\AllowedUploads;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Document::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Three layers on the file, on purpose:
            //  - `mimetypes` reads the CONTENT (finfo), not the file name;
            //  - `extensions` keeps the name honest about what it claims;
            //  - SafeUpload requires the two to agree with each other.
            'file' => [
                'required',
                'file',
                'max:'.AllowedUploads::MAX_KILOBYTES,
                'mimetypes:'.implode(',', AllowedUploads::mimeTypes()),
                'extensions:'.implode(',', AllowedUploads::extensions()),
                new SafeUpload,
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'legal_case_id' => ['nullable', $this->existsInWorkspace('legal_cases')->whereNull('deleted_at')],
            'is_template' => ['boolean'],
        ];
    }

    protected function existsInWorkspace(string $table): Exists
    {
        return Rule::exists($table, 'id')->where('workspace_id', $this->user()->workspace_id);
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
            'title.required' => 'Informe um nome para o documento.',
            'legal_case_id.exists' => 'Selecione um processo válido.',
        ];
    }
}
