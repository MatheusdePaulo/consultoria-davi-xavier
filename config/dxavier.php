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
        // Vai na mensagem de cobrança das parcelas no Pix.
        'pix_key' => '',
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
        // Cobrança de parcela no Pix (botão "Cobrar"): {parcela}, {valor}, {vencimento} e {pix} são trocados na hora.
        'pix_charge_template' => 'Oi, {nome}! Passando para lembrar da parcela {parcela} do acompanhamento: {valor}, com vencimento em {vencimento}. Chave Pix: {pix}. Se já pagou, me manda o comprovante, por favor!',
        'review_request_template' => 'Oi, {nome}! Sua opinião é muito importante para mim. Pode me contar em poucas palavras como está sendo o acompanhamento? Se eu puder usar seu depoimento no site, me avisa também.',
    ],

    // Mini Xavier (Fase 6). "knowledge" = o que a IA sabe sobre a consultoria; ela não inventa além disso.
    'chatbot' => [
        'enabled' => true,
        'knowledge' => "- O acompanhamento principal do Davi dura 12 meses: é o tempo para construir uma evolução contínua, com ajustes ao longo do caminho.\n- O acompanhamento é individual: primeiro a pessoa conversa com o Davi, que entende o momento e o objetivo dela.\n- O acompanhamento acontece pelo aplicativo (evolução e envio das refeições). O contato direto com o Davi é pelo WhatsApp.\n- Dá para mandar vídeos dos exercícios pelo WhatsApp para o Davi corrigir a execução.\n- O Davi atende online e presencialmente.\n- Valores: o Davi passa direto, depois de entender o objetivo da pessoa.",
    ],

    // Assistente de vendas (Painel → Assistente de vendas): a IA (Gemini) SUGERE mensagens de WhatsApp para o Davi
    // revisar e enviar — ela não conversa com o aluno. "base" vale para todas as situações; cada situação tem o seu objetivo.
    // As regras fixas (sem prometer resultado, sem prescrição, formato da resposta) ficam no código (SalesAssistant).
    'assistant' => [
        'base' => "Você é o assistente de vendas e relacionamento do Davi Xavier, da TEAM DXavier (acompanhamento individual com foco em evolução física, de 12 meses, online e presencial).\nVocê NÃO fala com o aluno: você escreve sugestões de mensagem de WhatsApp para o Davi revisar e enviar.\nEscreva como o próprio Davi, na primeira pessoa do singular (eu), em português do Brasil, com tom próximo, seguro e respeitoso. Frases curtas, jeito de conversa de WhatsApp, sem parecer robô e sem textão. No máximo 1 emoji por mensagem.\nUse o primeiro nome da pessoa quando souber. Sempre termine com uma pergunta ou um próximo passo claro.",
        'close_lead' => "Objetivo: FECHAR o acompanhamento com um lead que já conversou com o Davi.\nEntenda em que ponto a pessoa está pela conversa. Mostre que o acompanhamento é individual e pensado para a rotina dela. Conduza para um próximo passo concreto (marcar uma conversa rápida, confirmar o plano, enviar a forma de pagamento).\nUse urgência só se for verdadeira e nunca pressione nem faça a pessoa se sentir culpada.",
        'welcome' => "Objetivo: dar BOAS-VINDAS a um lead que acabou de chegar.\nAgradeça o interesse, apresente o Davi em uma frase e faça UMA pergunta para entender o objetivo e o momento da pessoa. Nada de falar de preço ainda.",
        'objection' => "Objetivo: responder uma OBJEÇÃO do lead (preço, falta de tempo, \"vou pensar\", \"já tentei antes\", \"depois eu vejo\").\nPrimeiro valide o que a pessoa sentiu, sem discutir. Depois reenquadre mostrando o valor do acompanhamento individual (ajustes ao longo do caminho, contato direto com o Davi). Termine com uma pergunta que descubra o que de fato está travando a decisão.",
        'late_payment' => "Objetivo: COBRAR uma parcela atrasada com educação e firmeza, sem constranger o aluno.\nLembre da parcela de forma leve, pergunte se aconteceu alguma coisa e facilite: combinar uma nova data ou outra forma de pagamento. Se a pessoa já pagou, peça o comprovante. Deixe claro que o acompanhamento continua importante.",
        'renewal' => "Objetivo: RENOVAR o acompanhamento de um aluno cujo período está acabando.\nValorize a caminhada até aqui (sem prometer resultado), pergunte quais são os próximos objetivos e convide para conversar sobre a renovação.",
        'review_request' => "Objetivo: pedir um DEPOIMENTO ao aluno sobre o acompanhamento.\nAgradeça a confiança, peça que conte em poucas palavras como está sendo a experiência e pergunte se o Davi pode publicar o depoimento no site (autorização).",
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
        'policy_updated_at' => '2026-12-11',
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
