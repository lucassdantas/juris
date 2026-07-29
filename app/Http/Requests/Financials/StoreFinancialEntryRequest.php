<?php

namespace App\Http\Requests\Financials;

use App\Enums\FinancialEntryType;
use App\Models\FinancialEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;

class StoreFinancialEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', FinancialEntry::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', new Enum(FinancialEntryType::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            // Sent already in centavos — the front converts before submitting
            // (MoneyInput), so the server never parses a "R$" string.
            'total_cents' => ['required', 'integer', 'min:1'],
            'installments_count' => ['required', 'integer', 'min:1', 'max:60'],
            'first_due_date' => ['required', 'date_format:Y-m-d'],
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
            'total_cents.required' => 'Informe o valor total.',
            'total_cents.min' => 'O valor deve ser maior que zero.',
            'installments_count.required' => 'Informe o número de parcelas.',
            'installments_count.min' => 'O número de parcelas deve ser ao menos 1.',
            'installments_count.max' => 'Número de parcelas muito alto.',
            'first_due_date.required' => 'Informe o vencimento da primeira parcela.',
            'legal_case_id.exists' => 'Selecione um processo válido.',
            'person_id.exists' => 'Selecione um cliente válido.',
        ];
    }
}
