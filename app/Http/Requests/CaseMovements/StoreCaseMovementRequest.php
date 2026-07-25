<?php

namespace App\Http\Requests\CaseMovements;

use Illuminate\Foundation\Http\FormRequest;

class StoreCaseMovementRequest extends FormRequest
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
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'occurred_on.before_or_equal' => 'A data do andamento não pode ser futura.',
        ];
    }
}
