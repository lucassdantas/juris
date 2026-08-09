<?php

namespace App\Http\Requests\Team;

use App\Enums\UserRole;
use App\Models\TeamMember;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Cobre os dois convites do plano da Fase 6: alguém novo (sem
 * team_member_id, 'name' obrigatório) e a promoção de um "responsável sem
 * acesso" existente (team_member_id aponta pra ele, 'name' vem do cadastro
 * já feito).
 */
class InviteTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('invite', TeamMember::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'team_member_id' => [
                'nullable',
                Rule::exists('team_members', 'id')->where('workspace_id', $this->user()->workspace_id),
            ],
            'name' => ['required_without:team_member_id', 'string', 'max:255'],
            'oab_number' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:20'],
            'title' => ['nullable', 'string', 'max:255'],
            // E-mail já cadastrado em qualquer escritório barra aqui: é o
            // e-mail de login e users.email é único no sistema inteiro.
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', new Enum(UserRole::class)],
        ];
    }

    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function (ValidatorContract $validator) {
            $teamMember = $this->resolveTeamMember();

            if ($teamMember !== null && $teamMember->user_id !== null) {
                $validator->errors()->add('team_member_id', 'Este membro já tem acesso ao sistema.');
            }
        });
    }

    public function resolveTeamMember(): ?TeamMember
    {
        return $this->filled('team_member_id')
            ? TeamMember::query()->find($this->integer('team_member_id'))
            : null;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required_without' => 'Informe o nome.',
            'email.required' => 'Informe o e-mail do convite.',
            'email.unique' => 'Este e-mail já está cadastrado no Juris.',
            'role.required' => 'Selecione o papel.',
        ];
    }
}
