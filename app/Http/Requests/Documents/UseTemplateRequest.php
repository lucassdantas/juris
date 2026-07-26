<?php

namespace App\Http\Requests\Documents;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UseTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Copying a template creates a document, so the check is `create`.
        // `view` on the template itself comes from the global scope + Policy
        // in the controller.
        return $this->user()->can('create', Document::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'legal_case_id' => [
                'required',
                Rule::exists('legal_cases', 'id')
                    ->where('workspace_id', $this->user()->workspace_id)
                    ->whereNull('deleted_at'),
            ],
            'title' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'legal_case_id.required' => 'Escolha o processo que vai receber a cópia.',
            'legal_case_id.exists' => 'Selecione um processo válido.',
        ];
    }
}
