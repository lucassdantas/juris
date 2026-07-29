<?php

namespace App\Http\Requests\Financials;

use App\Enums\FinancialEntryType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;

/**
 * Metadata only — total_cents and installments_count are not here on
 * purpose (see Actions\Financials\UpdateFinancialEntry).
 */
class UpdateFinancialEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('financial_entry'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', new Enum(FinancialEntryType::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'legal_case_id' => ['nullable', $this->existsInWorkspace('legal_cases')->whereNull('deleted_at')],
            'person_id' => ['nullable', $this->existsInWorkspace('people')->whereNull('deleted_at')],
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
            'type.required' => 'Selecione o tipo do lançamento.',
            'legal_case_id.exists' => 'Selecione um processo válido.',
            'person_id.exists' => 'Selecione um cliente válido.',
        ];
    }
}
