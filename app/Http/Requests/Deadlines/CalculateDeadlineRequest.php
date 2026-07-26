<?php

namespace App\Http\Requests\Deadlines;

use App\Enums\DeadlineStartRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class CalculateDeadlineRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Any authenticated member may run the calculator; what must never
        // cross offices is the holiday table it reads, and that is scoped by
        // the user's workspace in the controller.
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reference_date' => ['required', 'date_format:Y-m-d'],
            'days' => ['required', 'integer', 'min:1', 'max:365'],
            'rule' => ['required', new Enum(DeadlineStartRule::class)],
            'doubled' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference_date.required' => 'Informe a data de partida da contagem.',
            'reference_date.date_format' => 'Informe uma data válida.',
            'days.required' => 'Informe quantos dias úteis o prazo tem.',
            'days.integer' => 'O prazo deve ser um número inteiro de dias úteis.',
            'days.min' => 'O prazo deve ter pelo menos 1 dia útil.',
            'days.max' => 'O prazo não pode passar de 365 dias úteis.',
            'rule.required' => 'Informe o que a data representa.',
        ];
    }
}
