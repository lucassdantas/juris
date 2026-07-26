<?php

namespace App\Http\Requests\Documents;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Metadata only. Replacing the file is a new version, never an edit — the
 * previous one has to stay downloadable.
 */
class UpdateDocumentRequest extends FormRequest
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
            'title.required' => 'Informe um nome para o documento.',
            'legal_case_id.exists' => 'Selecione um processo válido.',
        ];
    }
}
