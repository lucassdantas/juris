<?php

namespace App\Http\Requests\Financials;

use Illuminate\Foundation\Http\FormRequest;

class RegisterPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('registerPayment', $this->route('financial_installment')->entry);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Both optional: an untouched baixa is "hoje, valor cheio".
            'paid_at' => ['nullable', 'date_format:Y-m-d'],
            'paid_amount_cents' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'paid_at.date_format' => 'Informe uma data válida.',
            'paid_amount_cents.integer' => 'Valor pago inválido.',
        ];
    }
}
