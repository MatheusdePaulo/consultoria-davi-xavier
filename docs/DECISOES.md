# Decisões do projeto

Registro das escolhas feitas quando o pedido estava ambíguo ou quando a realidade do projeto
era diferente do que foi descrito. Formato: **decisão** — motivo.

## Fase 1 — Base do painel

### Diferenças entre o briefing e o projeto real
- **Laravel 13 / PHP 8.3** (o briefing fala em Laravel 11 / PHP 8.2+) — é o que está instalado; o código segue a versão real.
- **O `/chat` ainda não usa Gemini.** Hoje é um roteiro fixo (FAQ por palavras-chave) rodando no navegador. A integração real fica para a Fase 6.
- **A landing não tem seção "Planos".** As seções são: hero, resultados, sobre, serviços (projeto de 12 meses), depoimentos e motivação.
- **Arquivos de referência ausentes:** `painel-admin-simulacao.html` e `Acompanhamento_Mensal_4D_-_Copia.xlsx` não estão no projeto. Precisam ser colocados em `docs/referencias/` antes da Fase 2.

### Autenticação e acesso
- **Login próprio e simples, sem Laravel Breeze** — evita uma dependência nova e telas que não seguem o design system. Rotas em `/painel/entrar` e `/painel/sair`.
- **Sem cadastro público nem "esqueci minha senha" por e-mail** nesta fase — o dono cria os usuários e redefine senhas pelo painel. O primeiro acesso em produção é criado com `php artisan admin:create-user`. A recuperação por e-mail entra quando o SMTP estiver configurado.
- **Perfis:** `owner` (Davi, acesso total) e `assistant` (sem financeiro, usuários, configurações e auditoria). Implementado com Policy (`UserPolicy`) e Gates (`access-finance`, `manage-settings`, `view-audit-log`).
- **Usuários não são apagados, são desativados** — preserva o histórico da auditoria. Quem é desativado perde a sessão na hora (middleware `active`).
- **Sempre existe pelo menos um dono ativo**; o dono não pode se rebaixar nem se desativar.
- **Limite de login:** 5 tentativas por e-mail + IP a cada 60 s (configurável em `config/dxavier.php`). Usuário desativado recebe a mesma mensagem genérica de erro, para não revelar quais e-mails existem.
- **Senha forte:** 10+ caracteres, maiúscula, minúscula, número e símbolo. Em produção também recusa senhas vazadas (`uncompromised`).
- **2FA preparado, não ativo:** colunas `two_factor_*` (criptografadas) já existem em `users`. A tela de ativação fica para a Fase 7.

### Estrutura
- **Domínio em `app/Domain/{Modulo}`** (pedido do briefing). O núcleo do painel (configurações, auditoria, perfis) ficou em `app/Domain/Core`. As pastas dos outros módulos são criadas conforme cada fase, para não deixar pastas vazias.
- **O model `User` continua em `app/Models`** — é o padrão do Laravel e o lugar onde o sistema de autenticação o procura.
- **Controllers do painel em `app/Http/Controllers/Admin`** e rotas em `routes/admin.php` (prefixo `/painel`, nomes `admin.*`).
- **CSS do painel separado** (`resources/css/admin.css`) — mesmo design system do site, mas com botões sem a animação de pulsar, para uso diário. As páginas públicas não foram alteradas.

### Configurações e compliance
- **Padrões em `config/dxavier.php`, valores editados na tabela `settings`** (chave/valor JSON, com cache invalidado ao salvar). Lidos sempre pelo serviço `App\Domain\Core\Services\Settings`.
- **Textos de compliance** (avisos de resultados, depoimentos e chatbot) e a **lista de palavras de alerta** ficam nas configurações — nada espalhado no código.
- **Semanas do mês configuráveis** no formato `1-4,5-11,12-18,19-25,26-fim`, validadas pela classe `MonthWeeks` (sem buracos, sem sobreposição, última termina em "fim").

### Auditoria
- **Tabela `audit_logs`** com quem, o quê, sobre qual registro, quando e IP. Registros só são criados, nunca editados.
- **Dados sensíveis nunca entram na auditoria:** o `AuditLogger` remove senhas, 2FA e chaves de saúde/corpo (`weight`, `measurements`…) antes de gravar. A lista fica em `config/dxavier.php`.

### Infraestrutura
- **Fuso `America/Fortaleza`, idioma `pt_BR`** (mensagens de validação traduzidas em `lang/pt_BR`).
- **Banco local e testes em SQLite; produção em MySQL** — as migrations usam só recursos compatíveis com os dois.
- **Cabeçalhos de segurança** em todas as respostas (`nosniff`, `SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`, HSTS em HTTPS). O painel também envia `noindex` e `no-store`.
- **Sem Content-Security-Policy por enquanto** — as páginas públicas usam scripts inline. Fica para a revisão de segurança da Fase 7.
- **CI no GitHub Actions** (`.github/workflows/tests.yml`): `composer audit`, build do Vite, Pint e testes a cada push/PR.
- **PHPUnit** (já instalado no projeto) em vez de Pest — evita trocar a ferramenta de testes.

## Fase 2 — Leads & métricas (substitui a planilha)

### De onde vem cada número
| Indicador | Fonte |
|---|---|
| Boas-vindas, Respostas | Mudança do lead para a etapa (no dia em que aconteceu) **+** lançamento manual no Registro do dia (contatos que não viraram lead no sistema) |
| Agendado, Realizado, No-show | Mudança do lead para a etapa |
| Vendas / Vendas FUP | Venda registrada no lead. É **Venda FUP** se o lead passou pela etapa FUP antes; senão, **Venda nova** (automático) |
| Fat. Bruto | Soma dos valores das vendas |
| Fat. Caixa | Registro do dia (na Fase 3 os pagamentos dos alunos também entram aqui) |
| Histórico importado | Colunas `legacy_*` do Registro do dia, preenchidas só pelo importador |

- **A data que conta é a do evento (`occurred_at`), não a do clique** — dá para lançar com data retroativa ("Quando") e o número cai no dia certo.
- **Reagendar conta como novo agendamento** (cada ida para "Agendado" soma 1).
- **"Venda" não aparece nos botões de etapa:** só entra registrando a venda com valor, para o Fat. Bruto nunca ficar sem valor.
- **"Desfazer a última mudança de etapa"** existe para clique errado. Venda não se desfaz por ali.
- **Assistente** não vê valores em dinheiro (KPIs, venda, caixa, exportação) — gate `access-finance`.
- **Exclusão de lead é definitiva** (LGPD) e só o dono faz; a venda fica, sem o vínculo, para não mudar o faturamento passado.

### Fórmulas — erros da planilha antiga que NÃO foram replicados
- **Semanas** somam só os dias da semana configurada (a planilha tinha `G17 = SUM(AB4:AF5)`, linha errada).
- **Nenhum valor fixo** (a planilha tinha `C19 = 1` digitado).
- **Fat. Caixa semanal/total** sempre calculado (faltava a fórmula em `D22`, por isso o compilado mostrava caixa 0).
- **No-show % = no-shows ÷ agendados, uma divisão só** (a planilha dividia de novo em `C30`).
- **Taxas sem base** (divisor zero) aparecem como "—", não `#DIV/0!`.
- **Rótulos corrigidos:** "Respostas" e "Boas-vindas".
- **"Curso" (célula R19)** estava vazio e sem fórmula na planilha: não foi incluído. Se for um indicador, me digam o que conta.

### Importador
- **Os dias são lidos pela posição da coluna** (C = dia 1, D = dia 2…). Na planilha de abril, 25 das 30 datas da linha 2 são de **outubro** de 2026 (e as 5 de T, Y, AA, AC, AE são de abril). O importador avisa a divergência e segue pela posição.
- **O ano vem das datas da planilha** (o mais frequente) — dá para informar outro na tela ou no comando.
- **Só valores digitados são importados**; fórmulas da planilha são ignoradas e recalculadas.
- **Reimportar o mesmo mês substitui** os números do mês e não duplica leads (mesmo telefone ou, sem telefone, mesmo nome).
- **Leads da tabela "Fechamento/FUP"** entram na etapa FUP, origem "Outro", com potencial, próximo passo e objeção.
- **A planilha real do cliente não vai para o Git** (`docs/referencias/` ignorado). Os testes recriam a aba de abril com os mesmos números e os mesmos erros (`tests/Support/LegacySpreadsheetFixture.php`).

### Outras escolhas
- **Ficha do lead em página própria**, não em gaveta (drawer): funciona melhor no celular e o link pode ser compartilhado.
- **Kanban ficou para depois** (era opcional no briefing). A lista tem filtros por etapa e "FUP vencido".
- **Leads automáticos do chatbot ficam para a Fase 6**, junto com o back-end do chat. Hoje o chat é um roteiro no navegador e **não pede telefone**, então ainda não gera um lead útil.
- **Gráficos em SVG/CSS no próprio Blade**, sem biblioteca de gráficos (nada novo para carregar no celular).
- **Cache das métricas:** só os números por dia vão para o cache (array simples; o Laravel 13 bloqueia objetos no cache por segurança). Qualquer alteração em eventos, vendas ou registros do dia invalida na hora.
- **Exportação XLSX com fórmulas** (as somas semanais e o compilado são fórmulas certas, para conferir no Excel). O PDF sai em A4 paisagem.
- **Bibliotecas novas (aprovadas):** `phpoffice/phpspreadsheet` (ler/gerar .xlsx) e `barryvdh/laravel-dompdf` (PDF).
- **Atualizações de segurança do Symfony** (`http-kernel`, `routing`, `mailer` e dependências, só versões de correção 7.4.x) — o `composer audit` apontava falhas e o CI travaria.

## Fases 3 a 5 — Alunos, Resultados, Marketing e Avaliações

Pedidas juntas, sem briefing detalhado: o escopo abaixo foi definido a partir do roadmap e do que já existia no painel.

### Layout do painel
- **Largura fluida no desktop** (antes era limitada a ~1150 px e sobrava muito espaço nas laterais). O limite agora é 2000 px, só para monitores muito largos. Listas e formulários ganham colunas extras em telas largas (`xl`/`2xl`); no celular continua tudo em uma coluna.
- **Menos informação por tela:** detalhes secundários ficam recolhidos (períodos anteriores do aluno, ver mais do depoimento) e as listas mostram só nome, situação e o alerta que importa.
- **Landing page e tela de entrada não foram alteradas.**

### Fase 3 — Alunos, pagamentos e renovações
- **Aluno é um cadastro próprio**, ligado ao lead de origem (opcional). Na ficha do lead com venda aparece "Cadastrar como aluno", que já traz os dados de contato. Um lead vira aluno uma vez só.
- **Período = contrato.** Cada período guarda plano, início, fim e valor. Renovar é abrir um novo período, que começa no dia seguinte ao fim do anterior. O primeiro é "Primeiro período"; os seguintes, "Renovação" (automático).
- **Fim do período = início + duração do plano − 1 dia**, sem "estourar" meses curtos (31/01 + 1 mês → 28/02).
- **Parcelas geradas sozinhas**, mensais, no mesmo dia do 1º vencimento. O centavo que sobra da divisão vai na 1ª parcela, para a soma bater com o total.
- **Situação da parcela não é gravada:** é calculada (paga / a vencer / em atraso) a partir da data de pagamento e do vencimento.
- **Parcela paga entra no Fat. Caixa do dia do pagamento**, automaticamente. O campo de caixa do Registro do dia passa a ser só para **outros** recebimentos (o texto de ajuda foi atualizado). Lançar a mesma parcela nos dois lugares conta duas vezes.
- **Renovação não conta como "Venda" nem entra no Fat. Bruto:** "Vendas" continua sendo o resultado do funil de leads. Se o Davi quiser renovações no bruto, é um ajuste pequeno.
- **"Desfazer baixa"** existe para clique errado (fica na auditoria).
- **Planos** (nome, meses, valor e parcelas sugeridos) ficam em Alunos → Planos, só para o dono. Plano não é apagado, só desativado; cada período guarda uma cópia do nome.
- **Renovações:** aluno **ativo** cujo período atual termina em até N dias (padrão 30, em Configurações → Alunos) ou já terminou sem renovar. Pausado e encerrado não entram.
- **Assistente** vê os alunos, as datas e o plano, mas não vê valores, parcelas nem a visão "Em atraso", e não abre período nem dá baixa (gate `access-finance`).
- **Exclusão do aluno é definitiva** (LGPD) e só o dono faz. Parcelas em aberto somem; **as pagas ficam no caixa, sem o vínculo**, para o faturamento passado não mudar.
- **Sem dados de saúde** (peso, medidas, doenças) no cadastro do aluno.
- **Novas mensagens-modelo** em Automação: renovação, lembrete de parcela e pedido de avaliação (botão WhatsApp na ficha do aluno).

### Fase 4 — Resultados (antes/depois)
- **Fotos no disco privado** (`storage/app/private/results`), nunca em `public/`. Só abrem pelo painel, para quem está logado, com `no-store`.
- **Ao salvar, cada foto é regravada em JPEG** (no máximo 2400 px no lado maior — 1600 px nas fotos de depoimento —, girada conforme a câmera). Isso **apaga o EXIF**: localização GPS, modelo do celular e data. Precisa da extensão **GD** do PHP (já vem na Hostinger).
- **Fluxo:** rascunho → imprimir o termo → anexar o termo assinado (foto ou PDF) → o dono aprova. **Sem termo assinado não aprova.**
- **Texto do termo** fica em Configurações (`{nome}` vira o nome do aluno). É um modelo: **precisa ser revisado por um advogado** antes de usar.
- **Revogação:** "Aluno revogou" muda na hora para "Arquivado" (sai do site). O termo antigo fica guardado como prova do período em que valia; para voltar a usar, precisa de um termo novo.
- **Assistente** prepara (cadastra, anexa termo, arquiva); **só o dono aprova e exclui**.
- **Excluir apaga as fotos e o termo do disco** (LGPD).
- **A landing mostra os aprovados** desde a Fase 6 (ver abaixo).

#### Padronização das fotos (antes/depois em 1095×795) — 11/12/2026
- **Saída:** uma imagem de **exatamente 1095×795** (a mesma proporção do card de resultados da landing), em **WebP** (JPEG se o servidor não tiver WebP no GD), sem bordas, margens, divisórias, textos ou marcas. "ANTES/DEPOIS" continuam sendo etiquetas do card, fora do arquivo.
- **Formatos aceitos no cadastro:** 2 fotos separadas (antes | depois); **1 imagem com as 2 juntas** (só "Antes" preenchido, opção "2 fotos"); 4 fotos separadas (botão "+ Outro ângulo" = grade 2×2, antes à esquerda); **1 imagem com as 4 juntas** (opção "4 fotos em grade", o formato das fotos antigas do site). O sistema acha sozinho onde as fotos se dividem (faixa lisa ou emenda, com preferência pelo meio) e tira bordas lisas brancas/pretas (até 25% de cada lado).
- **Integridade:** só **recorte, zoom igual nos dois eixos, deslocamento, composição e conversão de formato**. Nada de IA generativa, filtro, suavização ou deformação. O servidor confere de novo cada enquadramento: a janela nunca sai da foto (sem área vazia), a altura vem sempre da proporção do quadro (não estica) e o zoom vai no máximo a 4×.
- **Detecção do corpo:** **MediaPipe Pose (`@mediapipe/tasks-vision` 1.3.0), rodando no navegador do painel.** A foto **não sai do computador**; da internet vêm só o programa (WASM, jsDelivr) e o modelo (~9 MB, Google), que ficam no cache do navegador. Sem internet ou sem detecção, fica o enquadramento pelo centro e o ajuste manual.
- **Zoom igual:** pela **distância vertical entre pontos do corpo que aparecem nas duas fotos** (cabeça, ombros, quadril, joelhos, tornozelos). **Nunca pela largura do corpo**, que é justamente o que muda com o resultado. Depois, as duas fotos são deslocadas para esses pontos ficarem na mesma altura; se a foto não tem espaço para isso, alinha o máximo possível e avisa.
- **Fluxo:** salvar o cadastro → o servidor monta pelo centro na hora → abre a tela **Enquadramento**, que já aplica o automático → o Davi confere (prévia com linhas-guia) e clica em **Salvar enquadramento**. Ajuste manual por foto: zoom, setas, arrastar, roda do mouse, "Restaurar esta foto", "Trocar antes ⇄ depois" e "Trocar as linhas". Avisos: foto ampliada mais de 1,35× (pode perder nitidez) e parte do corpo fora do quadro.
- **Arquivos:** as originais continuam intactas no disco privado (agora até **2400 px**, para sobrar resolução para o zoom). A montagem é um arquivo à parte (`results/composite/`), refeita a cada enquadramento salvo (a anterior é apagada) e apagada junto com o resultado. Dá para reenquadrar quando quiser.
- **Site:** com montagem, a landing usa ela (`/site/resultados/{id}/montagem`, mesma regra: só aprovado e com termo). Os resultados antigos, sem montagem, continuam como estavam até alguém abrir o enquadramento deles.
- **Sem fila (queue):** montar leva menos de 1 segundo no GD; a parte pesada (detecção) roda no navegador.

### Fase 5 — Marketing e Avaliações
- **"Avaliações" = depoimentos/notas dos alunos** (o ícone do menu era uma estrela). Avaliação física (medidas) não foi feita: seria dado de saúde e precisa de um cuidado próprio de LGPD.
- **Marketing = calendário de conteúdo do mês** (tema, canal, data, situação, legenda, link). No desktop é um calendário; no celular, uma lista por dia. Ao lado: contagem por situação e **leads do mês por origem**, para ver o que o conteúdo está trazendo.
- **Alerta de compliance:** tema/legenda dos posts, legendas do antes/depois e depoimentos são conferidos com as "palavras que geram alerta" das Configurações. Ignora acento e maiúsculas e pega variações no fim da palavra ("treino" → "treinos"), mas não pedaços de outras palavras. **Só avisa, não bloqueia.**
- **Depoimento só vai para o site aprovado E autorizado.** Aprovar exige a autorização marcada; tirar a autorização volta para "Pendente". Só o dono aprova e exclui.
- **Nota média** desconsidera as avaliações ocultas.

## Fase 6 — Chatbot com IA e conteúdo do site

### Mini Xavier (chat)
- **IA: Gemini** (como no briefing), pela API `generateContent`. Modelo padrão `gemini-3.5-flash`, trocável em `GEMINI_MODEL` (o Google renomeia os modelos com frequência: confira a lista em ai.google.dev antes de publicar). **A chave fica só no `.env` do servidor** (`GEMINI_API_KEY`); o navegador fala com `/chat/mensagem`.
- **O roteiro continua no navegador:** consentimento, triagem (nome → objetivo → atendimento → rotina → WhatsApp) e os botões de dúvidas usam as respostas fixas (rápidas e revisadas). **A IA responde as perguntas escritas.**
- **Plano B sempre:** sem chave, IA desligada no painel, erro/limite da API ou resposta com palavra de alerta → o chat usa a resposta fixa. O site nunca fica sem responder.
- **Regras da IA no servidor** (não editáveis pelo painel, para não serem apagadas sem querer): diz que é IA, sem preço, sem promessa de resultado, sem dieta/rotina de exercícios, saúde → Davi e médico, não pede dados pessoais, ignora pedidos para mudar as regras. O painel edita só **o que a IA sabe** sobre a consultoria.
- **Conversas não são guardadas** (nem no banco, nem no log). Só os números de erro da API vão para o log.
- **Limite por IP:** 12 mensagens/minuto e 150/dia (custo da API e abuso); 5 leads/hora. O formulário do lead tem um campo isca contra robôs.
- **Lead automático:** com consentimento, ao fim da triagem o chat pede o WhatsApp (dá para pular) e cria o lead com origem "Chatbot", etapa "Novo", as respostas nas observações e o registro do consentimento (data, IP, versão `chat-v1`). Telefone que já existe no funil não duplica: vira uma anotação "Voltou pelo chat do site".
- **O chat de dúvidas da landing (`/chat/duvidas`) não pede dados**, como antes.
- **Painel → Chatbot** (só o dono): liga/desliga a IA, edita o que ela sabe, mostra se a chave está configurada e tem um campo para testar uma pergunta.

### Conteúdo do site
- **O visual da landing não mudou.** Mudou só de onde vêm os dados:
  - **WhatsApp** de todos os botões da landing e do chat = Configurações → WhatsApp (antes era `#` / número de exemplo).
  - **Resultados:** os antes/depois **aprovados e com termo assinado** entram primeiro no carrossel (antes | depois lado a lado, com o tempo de acompanhamento), seguidos das fotos fixas que já estavam no site.
  - **Depoimentos:** havendo depoimentos **aprovados e autorizados**, eles substituem os cartões de exemplo ("aguardando autorização"), no mesmo cartão de conversa, com nome e nota.
- **Fotos na landing** saem por `/site/resultados/{id}/antes|depois`, que só responde para antes/depois aprovado e autorizado. Cache de 5 minutos, para uma revogação sair do ar rápido.
- **Os textos da landing (títulos, "sobre", serviços) não ficaram editáveis pelo painel:** cada seção é um "palco" de 1920 px com posições fixas do Figma, e um texto maior quebraria o layout. Se o Davi quiser trocar algum texto, é uma alteração pontual no código.
- **Painel → Conteúdo do site** (só o dono): mostra o que está no ar e permite esconder do site os antes/depois e/ou os depoimentos sem desaprovar nada.
- **A tela de entrada (`/`) não foi alterada.**

## Fase 7 — Segurança, LGPD e publicação

### Login
- **Sem 2FA, a pedido:** o Davi entra com e-mail e senha. "Manter conectado neste aparelho" já vem marcado e vale **90 dias** (`AUTH_REMEMBER_MINUTES`).
- **Trocar a senha derruba os outros aparelhos** (middleware `auth.session`), inclusive os "manter conectado". Quem troca a própria senha continua conectado no aparelho atual. Usuário desativado sai na próxima página que abrir (já era assim).
- **Sem "esqueci minha senha" por e-mail, a pedido:** o dono redefine a senha pelo painel (Usuários). O primeiro acesso é criado pelo comando `admin:create-user`.

### LGPD
- **Páginas públicas** no visual do site: `/privacidade`, `/termos-de-uso` e `/exclusao-de-dados`. Os textos são um **modelo para revisão de um advogado**. Usam o nome, CNPJ e e-mail de Configurações, e a data da versão fica em `config/dxavier.php` (`privacy.policy_updated_at`).
- **Links ligados:** no rodapé da landing (Informações) e no chat, trocando só o endereço, sem mudar o visual. **A tela de entrada (`/`) continua com o link `#`**, porque ela não pode ser alterada sem autorização.
- **Pedidos do titular** (excluir, acessar, corrigir): o formulário exige WhatsApp ou e-mail e uma confirmação, tem campo isca e limite de 5 envios por hora por IP. Cada pedido gera um protocolo e um prazo de **15 dias** (art. 19), configurável em `privacy.response_days`.
- **Painel → Pedidos LGPD** (só o dono; o menu mostra quantos estão em aberto):
  - lista os pedidos por prazo, marcando os atrasados;
  - mostra os leads e alunos com o mesmo WhatsApp ou e-mail;
  - registra o que foi feito ("Atendido" ou "Recusado", com o motivo).
- **A exclusão em si é feita nas telas de sempre** (botão Excluir do lead ou aluno), depois de confirmar a identidade. Não há botão de "apagar tudo" automático, para evitar apagar a pessoa errada por um formulário público.
- **Os pedidos ficam guardados** mesmo depois da exclusão, como prova de que o pedido foi atendido.
- **Sem exclusão automática por tempo:** a política diz "pelo tempo necessário" e o prazo fiscal para pagamentos. Se o advogado definir um prazo para leads que não viraram alunos, ele pode virar uma rotina agendada.

### Produção
- Em produção, os links são sempre `https` e **comandos que apagam o banco são bloqueados** (`migrate:fresh`, `db:wipe`, ...).
- **Páginas de erro** (403, 404, 419, 429, 500, 503) em português, com CSS embutido, para aparecerem mesmo se o build ou o banco falharem.
- `robots.txt` não indexa `/painel` nem as rotas do chat. O painel já mandava `noindex` e `no-store`.

### Publicação (Hostinger compartilhada)
- O plano mais barato pode não ter SSH nem Node. Por isso:
  - `php artisan app:deploy-package` gera, no computador, um `.zip` com `laravel/` (fora da pasta pública, já com o `vendor/` de produção) e `public_html/` (com o `index.php` apontando para `../laravel` e um `.htaccess` que força https);
  - `php artisan app:after-deploy` roda no servidor (por SSH ou por um Cron Job temporário): migrations, cache de produção e uma checagem que grava o resultado em `storage/logs/after-deploy.log`.
- **Sem symlink:** o `index.php` usa `usePublicPath(__DIR__)`, então não depende de `public_html → public`, que a Hostinger pode bloquear.
- **O zip nunca leva** `.env`, banco, testes, `node_modules`, nem as fotos e termos de `storage/app/private`. Atualizar o site não apaga nada disso.
- **Fila síncrona** (`QUEUE_CONNECTION=sync`): o sistema não usa jobs em segundo plano, então não precisa de um Cron fixo.
- Passo a passo em [`DEPLOY-HOSTINGER.md`](DEPLOY-HOSTINGER.md).

## Textos e SEO (pós-Fase 7)

- **Textos da entrada e da landing revisados** com foco em compliance: sem "graduando em Nutrição" (formação a confirmar), sem "correção dos exercícios", "envio de refeições", "consultas" ou "avaliação das medidas" nos textos novos, até o Davi confirmar o escopo autorizado e os registros profissionais (CREF/CRN).
- **Os textos novos respeitam o tamanho dos layouts fixos:** foram medidos no navegador (1920, 768 e 390 px). Quando a frase aprovada passava do espaço (cards de Serviços, rodapé, texto dos 12 meses), ela foi encurtada para manter as alturas e os espaçamentos originais.
- **CTA principal do hero → `/chat`** (antes `/chat/duvidas`): o "Comece sua jornada" leva para a conversa que faz a triagem.
- **SEO centralizado:** `App\Domain\Site\Seo` + `layouts/app` (title, description, robots, canonical, Open Graph e Twitter). Cada página define as seções `title`, `meta_description`, `robots` e `canonical`. As URLs canônicas usam `APP_URL` (o domínio oficial em produção), não o host da requisição.
- **Metadados da landing na versão conservadora** ("Acompanhamento Individual", sem "esportivo") até confirmar o escopo profissional.
- **JSON-LD** (Organization, Person, WebSite, WebPage) só com dados confirmados: sem endereço, sem estrelas/avaliações e sem cargo profissional.
- **`/chat` com `noindex, follow`**; o painel já mandava `X-Robots-Tag: noindex`. O `robots.txt` não bloqueia mais `/painel`, para o Google conseguir ler o `noindex`; quem protege o painel é o login.
- **`/sitemap.xml`:** `/`, `/site` e as páginas legais.
- **Um único `<h1>` por página:** na entrada, ele fica visível só para leitores de tela; no hero do celular, o título é um `role="heading"`, com o visual igual.
- **Sem FAQ, sem aviso extra nos Resultados e sem aviso institucional no rodapé:** cada um precisaria de um elemento visual novo e fica para aprovação.
