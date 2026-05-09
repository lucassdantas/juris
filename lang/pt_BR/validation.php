<?php

return [
    'required' => 'O campo :attribute é obrigatório.',
    'unique' => 'O :attribute já está sendo utilizado.',
    'max' => [
        'string' => 'O campo :attribute não pode ter mais que :max caracteres.',
    ],
    'exists' => 'O :attribute selecionado é inválido.',
    'attributes' => [
        'number' => 'número do processo',
        'type' => 'tipo',
        'status' => 'status',
        'responsible_user_id' => 'usuário responsável',
        'name' => 'nome',
        'cpf_cnpj' => 'CPF/CNPJ',
        'amount' => 'valor',
        'due_$date' => 'data de vencimento',
    ],
];
