<?php

/*
|--------------------------------------------------------------------------
| TEAM DXavier — padrões do painel
|--------------------------------------------------------------------------
|
| Valores PADRÃO. O que o Davi edita no painel fica na tabela `settings`
| e tem prioridade sobre este arquivo (ver App\Domain\Core\Services\Settings).
| Textos de compliance ficam aqui (e no painel), nunca espalhados no código.
|
*/

return [

    'company' => [
        'name' => 'TEAM DXavier',
        'owner_name' => 'Davi Xavier',
        'domain' => 'davirxavier.com',
        'whatsapp' => env('DXAVIER_WHATSAPP', ''),
        'instagram' => '',
        'email' => '',
        'cnpj' => '',
        'professional_registry' => '',
    ],

    'compliance' => [
        'results_disclaimer' => 'Os resultados variam de pessoa para pessoa e dependem de fatores individuais como rotina, histórico e constância.',
        'testimonials_disclaimer' => 'Depoimentos publicados com autorização dos alunos. A experiência de cada pessoa é individual.',
        'chatbot_disclaimer' => 'O Mini Xavier é uma inteligência artificial e pode errar. Ele não substitui o Davi nem orientação de um profissional de saúde.',
        'forbidden_words' => ['nutricionista', 'garantido', 'garantia de resultado', 'emagreça', 'treino'],
    ],

    'metrics' => [
        // Semanas do mês (dias). "fim" = último dia do mês.
        'week_ranges' => '1-4,5-11,12-18,19-25,26-fim',
    ],

    'security' => [
        'login_max_attempts' => 5,
        'login_decay_seconds' => 60,

        // Chaves que NUNCA vão para a auditoria (senhas, 2FA e, nos próximos módulos, dados de saúde/corpo).
        'audit_redacted_keys' => [
            'password', 'password_confirmation', 'current_password', 'remember_token',
            'two_factor_secret', 'two_factor_recovery_codes',
            'weight', 'measurements', 'body_fat', 'health_notes', 'photos',
        ],
    ],

];
