<?php

namespace App\Http\Requests\CalendarEvents;

use App\Enums\CalendarEventType;
use App\Models\CalendarEvent;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;

class StoreCalendarEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', CalendarEvent::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', new Enum(CalendarEventType::class)],
            'title' => ['required', 'string', 'max:255'],
            // The form sends a date plus optional times; prepareForValidation
            // folds them into the São Paulo instants below.
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'legal_case_id' => ['nullable', $this->existsInWorkspace('legal_cases')->whereNull('deleted_at')],
            'assigned_to' => ['nullable', $this->existsInWorkspace('team_members')->whereNull('deleted_at')],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Fold `date` + optional `time`/`end_time` into concrete São Paulo instants.
     * A fatal deadline with no time runs until 23:59:59; other types default to
     * the start of the work day (see CalendarEventType::defaultTime).
     */
    protected function prepareForValidation(): void
    {
        $type = CalendarEventType::tryFrom((string) $this->input('type'));
        $date = $this->input('date');

        if ($type === null || blank($date)) {
            return;
        }

        $startTime = $this->filled('time') ? (string) $this->input('time') : $type->defaultTime();

        $merge = ['starts_at' => $this->composeSaoPaulo((string) $date, $startTime)];

        if ($this->filled('end_time')) {
            $merge['ends_at'] = $this->composeSaoPaulo((string) $date, (string) $this->input('end_time'));
        }

        $this->merge($merge);
    }

    /**
     * Builds a naive São Paulo wall-clock string ("Y-m-d H:i:s") from a date
     * and a time. Returns null on malformed input so validation can reject it.
     */
    private function composeSaoPaulo(string $date, string $time): ?string
    {
        $time = strlen($time) === 5 ? $time.':00' : $time;

        try {
            return CarbonImmutable::createFromFormat('Y-m-d H:i:s', "{$date} {$time}", 'America/Sao_Paulo')
                ->toDateTimeString();
        } catch (\Throwable) {
            return null;
        }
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
            'title.required' => 'Informe um título para o compromisso.',
            'date.required' => 'Informe a data do compromisso.',
            'date.date_format' => 'Informe uma data válida.',
            'starts_at.required' => 'Informe a data do compromisso.',
            'ends_at.after_or_equal' => 'O término não pode ser antes do início.',
            'legal_case_id.exists' => 'Selecione um processo válido.',
            'assigned_to.exists' => 'Selecione um responsável válido.',
        ];
    }
}
