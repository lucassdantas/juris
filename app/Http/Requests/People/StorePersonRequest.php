<?php

namespace App\Http\Requests\People;

use App\Enums\PersonType;
use App\Models\Person;
use App\Rules\ValidDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Unique;

class StorePersonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Person::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', new Enum(PersonType::class)],
            'name' => ['required', 'string', 'max:255'],
            'display_name' => ['nullable', 'string', 'max:255'],
            'document' => [
                'nullable',
                'string',
                new ValidDocument($this->personType()),
                $this->uniqueDocumentRule(),
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'main_contact' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'address_zip' => ['nullable', 'string', 'max:8'],
            'address_street' => ['nullable', 'string', 'max:255'],
            'address_number' => ['nullable', 'string', 'max:20'],
            'address_complement' => ['nullable', 'string', 'max:255'],
            'address_district' => ['nullable', 'string', 'max:255'],
            'address_city' => ['nullable', 'string', 'max:255'],
            'address_state' => ['nullable', 'string', 'size:2'],
        ];
    }

    /**
     * Documents are compared as digits, so formatting never creates duplicates.
     */
    protected function prepareForValidation(): void
    {
        foreach (['document', 'address_zip'] as $field) {
            $raw = (string) $this->input($field);

            if (blank($raw)) {
                continue;
            }

            $digits = preg_replace('/\D/', '', $raw) ?? '';

            // Input with no digits at all ("nao-e-um-cpf") is kept as typed:
            // replacing it with an empty string would make `nullable` accept
            // it silently instead of failing validation.
            $this->merge([$field => $digits === '' ? $raw : $digits]);
        }
    }

    protected function personType(): ?PersonType
    {
        return PersonType::tryFrom((string) $this->input('type'));
    }

    /**
     * Uniqueness is per workspace: two firms may both have the same client.
     */
    protected function uniqueDocumentRule(): Unique
    {
        return Rule::unique('people', 'document')
            ->where('workspace_id', $this->user()->workspace_id)
            ->whereNull('deleted_at');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'document.unique' => 'Já existe uma pessoa com este documento neste escritório.',
        ];
    }
}
