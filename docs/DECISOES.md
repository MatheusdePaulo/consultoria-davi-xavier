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
