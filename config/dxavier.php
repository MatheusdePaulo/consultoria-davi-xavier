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

    // Mensagens-modelo do funil ({nome} = primeiro nome do lead). Texto dentro das regras de compliance:
    // sem prometer resultado, sem "nutricionista", sem prescrição.
    'automation' => [
        'welcome_template' => 'Oi, {nome}! Aqui é o Davi, da TEAM DXavier. Vi seu interesse na consultoria e quero entender o seu momento. Qual é o seu principal objetivo hoje?',
        'fup_template_1' => 'Oi, {nome}! Passando para saber se ficou alguma dúvida sobre o acompanhamento. Posso te ajudar com alguma coisa?',
        'fup_template_2' => 'Oi, {nome}! Ainda faz sentido a gente conversar sobre o seu acompanhamento? Se quiser, marco um horário rápido para te explicar como funciona.',
        'fup_template_3' => 'Oi, {nome}! Vou deixar a conversa em aberto por aqui. Quando for um bom momento para você, é só me chamar que seguimos juntos.',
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
