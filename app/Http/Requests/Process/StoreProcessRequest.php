<?php

namespace App\Http\Requests\Process;

use Illuminate\Foundation\Http\FormRequest;

class StoreProcessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Process::class);
    }

    public function rules(): array
    {
        return [
            'number' => 'required|string|max:255',
            'type' => 'required|in:civil,criminal,trabalhista,tributario,previdenciario,familia,empresarial,outros',
            'status' => 'required|in:ativo,suspenso,encerrado,arquivado,ganho,perdido',
            'category_id' => 'nullable|uuid|exists:categories,id',
            'court_id' => 'nullable|uuid|exists:courts,id',
            'responsible_user_id' => 'required|uuid|exists:users,id',
            'citation_date' => 'nullable|$date',
            'deadline_date' => 'nullable|$date',
            'action_value' => 'nullable|integer',
            'description' => 'nullable|string',
            'internal_notes' => 'nullable|string',
        ];
    }
}
