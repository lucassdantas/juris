<?php

namespace App\Http\Requests\Team;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('team_member'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $hasAccess = $this->route('team_member')->user_id !== null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'oab_number' => ['nullable', 'string', 'max:30'],
            // Uma vez com login, o e-mail é o de acesso — mudá-lo é assunto
            // de conta, não deste formulário de cadastro.
            'email' => [$hasAccess ? Rule::prohibited() : 'nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'title' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome.',
            'email.prohibited' => 'Este membro já tem acesso ao sistema — o e-mail de login não é editável aqui.',
        ];
    }
}
