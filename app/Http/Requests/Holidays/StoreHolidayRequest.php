<?php

namespace App\Http\Requests\Holidays;

use App\Enums\HolidayScope;
use App\Models\Holiday;
use App\Support\Deadlines\NationalHolidays;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreHolidayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Holiday::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => [
                'required',
                'date_format:Y-m-d',
                // One entry per day per office — a second one would say nothing
                // new and would show up twice in the calendar.
                Rule::unique('holidays', 'date')->where('workspace_id', $this->user()->workspace_id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'scope' => ['required', new Enum(HolidayScope::class)],
            'recurs_annually' => ['boolean'],
        ];
    }

    /**
     * Registering a day that is already a national holiday changes nothing and
     * only makes the calendar confusing, so we say so instead of accepting it.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $date = $this->input('date');

                if (! is_string($date) || $validator->errors()->has('date')) {
                    return;
                }

                try {
                    $parsed = CarbonImmutable::createFromFormat('Y-m-d', $date);
                } catch (\Throwable) {
                    return;
                }

                $national = NationalHolidays::forYear((int) $parsed->year);

                if (isset($national[$parsed->toDateString()])) {
                    $validator->errors()->add(
                        'date',
                        "Esse dia já é feriado nacional ({$national[$parsed->toDateString()]}) e o sistema já o considera.",
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => 'Informe a data do feriado.',
            'date.date_format' => 'Informe uma data válida.',
            'date.unique' => 'Já existe um feriado cadastrado nesta data.',
            'name.required' => 'Informe o nome do feriado.',
            'scope.required' => 'Informe a abrangência do feriado.',
        ];
    }
}
