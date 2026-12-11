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
        'domain' => 'davixavierconsultoria.com.br',
        'whatsapp' => env('DXAVIER_WHATSAPP', '+5585981288098'),
        'instagram' => 'davixavier.consultoria',
        'email' => '',
        'cnpj' => '',
        'professional_registry' => '',
    ],

    'compliance' => [
        'results_disclaimer' => 'Os resultados variam de pessoa para pessoa e dependem de fatores individuais como rotina, histórico e constância.',
        'testimonials_disclaimer' => 'Depoimentos publicados com autorização dos alunos. A experiência de cada pessoa é individual.',
        'chatbot_disclaimer' => 'O Mini Xavier é uma inteligência artificial e pode errar. Ele não substitui o Davi nem orientação de um profissional de saúde.',
        'forbidden_words' => ['nutricionista', 'garantido', 'garantia de resultado', 'emagreça', 'treino'],
        // Termo de autorização de imagem (antes/depois). {nome} = nome do aluno. Revisar com um advogado antes de usar.
        'image_authorization_term' => "Eu, {nome}, autorizo a TEAM DXavier a usar as fotos de antes e depois do meu acompanhamento no site e nas redes sociais da consultoria, sem qualquer pagamento.\n\nEstou ciente de que os resultados variam de pessoa para pessoa e de que posso cancelar esta autorização a qualquer momento, pedindo pelo WhatsApp. Depois do pedido, as fotos deixam de ser publicadas.\n\nPosso escolher se o meu nome aparece ou não junto das fotos.",
    ],

    // Mensagens-modelo do funil ({nome} = primeiro nome do lead). Texto dentro das regras de compliance:
    // sem prometer resultado, sem "nutricionista", sem prescrição.
    'automation' => [
        'welcome_template' => 'Oi, {nome}! Aqui é o Davi, da TEAM DXavier. Vi seu interesse na consultoria e quero entender o seu momento. Qual é o seu principal objetivo hoje?',
        'fup_template_1' => 'Oi, {nome}! Passando para saber se ficou alguma dúvida sobre o acompanhamento. Posso te ajudar com alguma coisa?',
        'fup_template_2' => 'Oi, {nome}! Ainda faz sentido a gente conversar sobre o seu acompanhamento? Se quiser, marco um horário rápido para te explicar como funciona.',
        'fup_template_3' => 'Oi, {nome}! Vou deixar a conversa em aberto por aqui. Quando for um bom momento para você, é só me chamar que seguimos juntos.',
        // Alunos (Fase 3) e avaliações (Fase 5)
        'renewal_template' => 'Oi, {nome}! Seu período de acompanhamento está chegando ao fim. Quero conversar com você sobre os próximos passos. Quando fica bom para você?',
        'payment_reminder_template' => 'Oi, {nome}! Passando para lembrar da parcela do acompanhamento. Se já pagou, me manda o comprovante, por favor. Qualquer coisa, estou por aqui!',
        'review_request_template' => 'Oi, {nome}! Sua opinião é muito importante para mim. Pode me contar em poucas palavras como está sendo o acompanhamento? Se eu puder usar seu depoimento no site, me avisa também.',
    ],

    // Mini Xavier (Fase 6). "knowledge" = o que a IA sabe sobre a consultoria; ela não inventa além disso.
    'chatbot' => [
        'enabled' => true,
        'knowledge' => "- O acompanhamento principal do Davi dura 12 meses: é o tempo para construir uma evolução contínua, com ajustes ao longo do caminho.\n- O acompanhamento é individual: primeiro a pessoa conversa com o Davi, que entende o momento e o objetivo dela.\n- O acompanhamento acontece pelo aplicativo (evolução e envio das refeições). O contato direto com o Davi é pelo WhatsApp.\n- Dá para mandar vídeos dos exercícios pelo WhatsApp para o Davi corrigir a execução.\n- O Davi atende online e presencialmente.\n- Valores: o Davi passa direto, depois de entender o objetivo da pessoa.",
    ],

    // O que a landing mostra a partir do painel (Fase 6). O visual da página não muda.
    'site' => [
        'show_results' => true,
        // Desligado: o carrossel de depoimentos fica com os prints (visual original). Ligar em Painel > Conteúdo do site.
        'show_reviews' => false,
    ],

    'students' => [
        // Quantos dias antes do fim do período o aluno aparece em "Renovações".
        'renewal_notice_days' => 30,
    ],

    'metrics' => [
        // Semanas do mês (dias). "fim" = último dia do mês.
        'week_ranges' => '1-4,5-11,12-18,19-25,26-fim',
    ],

    // SEO: o domínio vem de APP_URL (produção: https://davixavierconsultoria.com.br). Só dados confirmados.
    // og_image: imagem de compartilhamento 1200×630 (ainda não existe; enquanto isso usa a do hero, com o tamanho real).
    'seo' => [
        'region' => 'Pindoretama, Ceará',
        'areas_served' => ['Pindoretama', 'Cascavel'],
        'state' => 'Ceará',
        'og_image' => 'images/og-image.jpg',
        'og_image_fallback' => 'images/img-hero.png',
    ],

    // LGPD: prazo para responder pedidos do titular (art. 19: até 15 dias) e data da versão da política no site.
    'privacy' => [
        'response_days' => 15,
        'policy_updated_at' => '2026-12-09',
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
