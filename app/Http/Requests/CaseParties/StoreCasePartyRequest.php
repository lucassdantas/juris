<?php

namespace App\Http\Requests\CaseParties;

use App\Enums\CasePartyRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreCasePartyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('legal_case'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'person_id' => [
                'required',
                Rule::exists('people', 'id')->where('workspace_id', $this->user()->workspace_id),
                Rule::unique('case_parties')->where('legal_case_id', $this->route('legal_case')->id),
            ],
            'role' => ['required', new Enum(CasePartyRole::class)],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'person_id.exists' => 'Selecione uma pessoa válida.',
            'person_id.unique' => 'Esta pessoa já está vinculada ao processo com este papel.',
        ];
    }
}
