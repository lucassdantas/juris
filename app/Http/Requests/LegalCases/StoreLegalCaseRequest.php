<?php

namespace App\Http\Requests\LegalCases;

use App\Enums\CaseArea;
use App\Enums\CasePhase;
use App\Enums\CaseStatus;
use App\Models\LegalCase;
use App\Rules\ValidCnj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

class StoreLegalCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LegalCase::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'cnj_number' => ['nullable', 'string', new ValidCnj, $this->uniqueCnjRule()],
            'status' => ['required', new Enum(CaseStatus::class)],
            'phase' => ['required', new Enum(CasePhase::class)],
            'area' => ['required', new Enum(CaseArea::class)],
            'area_detail' => ['nullable', 'string', 'max:255'],
            'court' => ['nullable', 'string', 'max:255'],
            'claim_amount_cents' => ['nullable', 'integer', 'min:0'],
            'client_id' => ['required', $this->existsInWorkspace('people')],
            'responsible_id' => ['nullable', $this->existsInWorkspace('team_members')],
            'description' => ['nullable', 'string', 'max:5000'],
            'monitoring_enabled' => ['boolean'],
        ];
    }

    /**
     * The CNJ number is normalized to digits before validation, so
     * formatting never creates a false duplicate.
     */
    protected function prepareForValidation(): void
    {
        $raw = (string) $this->input('cnj_number');

        if (blank($raw)) {
            return;
        }

        $digits = preg_replace('/\D/', '', $raw) ?? '';

        // Text with no digits at all is kept as typed, so validation fails
        // instead of `nullable` silently accepting an emptied-out string.
        $this->merge(['cnj_number' => $digits === '' ? $raw : $digits]);
    }

    protected function existsInWorkspace(string $table): Exists
    {
        return Rule::exists($table, 'id')->where('workspace_id', $this->user()->workspace_id);
    }

    /**
     * Uniqueness is per workspace: two firms may track the same case.
     */
    protected function uniqueCnjRule(): Unique
    {
        return Rule::unique('legal_cases', 'cnj_number')
            ->where('workspace_id', $this->user()->workspace_id)
            ->whereNull('deleted_at');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cnj_number.unique' => 'Já existe um processo com este número CNJ neste escritório.',
            'client_id.exists' => 'Selecione um cliente válido.',
            'responsible_id.exists' => 'Selecione um responsável válido.',
        ];
    }
}
