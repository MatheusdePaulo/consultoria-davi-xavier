<?php

/*
| Mensagens de validação em português (só as regras usadas no projeto;
| acrescente aqui quando um módulo novo usar outra regra).
*/

return [
    'accepted' => 'O campo :attribute precisa ser aceito.',
    'array' => 'O campo :attribute precisa ser uma lista.',
    'boolean' => 'O campo :attribute precisa ser verdadeiro ou falso.',
    'confirmed' => 'A confirmação de :attribute não confere.',
    'current_password' => 'A senha atual está incorreta.',
    'date' => 'O campo :attribute não é uma data válida.',
    'different' => 'O campo :attribute precisa ser diferente de :other.',
    'email' => 'O campo :attribute precisa ser um e-mail válido.',
    'enum' => 'O valor escolhido em :attribute é inválido.',
    'image' => 'O campo :attribute precisa ser uma imagem.',
    'in' => 'O valor escolhido em :attribute é inválido.',
    'integer' => 'O campo :attribute precisa ser um número inteiro.',
    'max' => [
        'array' => 'O campo :attribute pode ter no máximo :max itens.',
        'file' => 'O arquivo :attribute pode ter no máximo :max kilobytes.',
        'numeric' => 'O campo :attribute pode ser no máximo :max.',
        'string' => 'O campo :attribute pode ter no máximo :max caracteres.',
    ],
    'mimes' => 'O arquivo :attribute precisa ser do tipo: :values.',
    'min' => [
        'array' => 'O campo :attribute precisa ter pelo menos :min itens.',
        'file' => 'O arquivo :attribute precisa ter pelo menos :min kilobytes.',
        'numeric' => 'O campo :attribute precisa ser pelo menos :min.',
        'string' => 'O campo :attribute precisa ter pelo menos :min caracteres.',
    ],
    'numeric' => 'O campo :attribute precisa ser um número.',
    'password' => [
        'letters' => 'A :attribute precisa ter pelo menos uma letra.',
        'mixed' => 'A :attribute precisa ter letras maiúsculas e minúsculas.',
        'numbers' => 'A :attribute precisa ter pelo menos um número.',
        'symbols' => 'A :attribute precisa ter pelo menos um símbolo (ex.: ! @ # $).',
        'uncompromised' => 'Essa :attribute já apareceu em um vazamento de dados. Escolha outra.',
    ],
    'regex' => 'O formato de :attribute é inválido.',
    'required' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute precisa ser um texto.',
    'unique' => 'Esse :attribute já está em uso.',
    'url' => 'O campo :attribute precisa ser um link válido.',

    'attributes' => [
        'email' => 'e-mail',
        'password' => 'senha',
        'name' => 'nome',
    ],
];
