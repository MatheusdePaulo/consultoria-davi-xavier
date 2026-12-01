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
