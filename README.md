# Team DXavier — Consultoria Davi Xavier

Site da consultoria esportiva do Davi Xavier: uma tela de entrada com dois caminhos,
a landing page da consultoria e o **Mini Xavier**, um assistente de chat que tira dúvidas
e faz a triagem inicial de quem quer começar o acompanhamento.

Domínio: **davirxavier.com**

## Stack

- **Laravel 13** (PHP 8.3) — rotas, views Blade e painel administrativo
- **Tailwind CSS 3.4** com tokens de cor e fonte vindos do Figma
- **Vite 6** como bundler
- JavaScript puro nas interações do site (carrosséis, animações por `IntersectionObserver`, chat) e Alpine.js no painel
- PHPUnit + GitHub Actions (testes, Pint e `composer audit` a cada push)

## Páginas

| Rota            | View                  | Descrição                                                        |
|-----------------|-----------------------|------------------------------------------------------------------|
| `/`             | `pages.entrada`       | Tela de entrada: "Conhecer a consultoria" ou "Converse com a IA" |
| `/site`         | `pages.landing.index` | Landing page da consultoria                                       |
| `/chat`         | `pages.chatbot`       | Chat com triagem do lead (consentimento LGPD → perfil → WhatsApp) |
| `/chat/duvidas` | `pages.chatbot`       | Chat só de dúvidas; abre num painel flutuante dentro da landing   |
| `/painel`       | `admin.*`             | Painel administrativo (login obrigatório) — em construção por fases |

### Landing page

`resources/views/pages/landing/sections/`: hero · resultados · sobre · serviços · depoimentos · motivação · rodapé,
além do botão flutuante de dúvidas (`chat-flutuante.blade.php`).

## Responsividade

- **Mobile (< 640px)** e **tablet (640–1023px):** layout em fluxo normal, com ajustes por breakpoint.
- **Desktop (≥ 1024px):** cada seção é um "palco" de 1920px fiel ao Figma, escalado com `zoom`
  para caber na largura da janela.

## Rodando localmente

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed   # cria usuários de EXEMPLO do painel (nunca em produção)

composer run dev    # servidor Laravel + Vite
php artisan test    # testes
```

Painel local: `/painel` com `davi@exemplo.test` (dono) ou `assistente@exemplo.test`, senha `Demo@DXavier2026`.

Para recriar os dados de exemplo do zero: `php artisan app:seed-demo --fresh` (bloqueado em produção).

Importar a planilha antiga pelo terminal (ou em Painel → Automação):

```bash
php artisan metrics:import-xlsx caminho/planilha.xlsx --dry-run   # só mostra
php artisan metrics:import-xlsx caminho/planilha.xlsx --force     # grava
```

Em produção, crie o primeiro acesso pelo terminal (a senha é gerada e mostrada uma vez):

```bash
php artisan admin:create-user email@dominio.com --name="Davi Xavier" --role=owner
```

## Painel administrativo

Entregue por fases (detalhes e escolhas em [`docs/DECISOES.md`](docs/DECISOES.md)):

1. **Base** ✅ — login com limite de tentativas, perfis (dono / assistente), usuários, configurações, textos de compliance, auditoria e CI.
2. **Leads & métricas** ✅ — funil com histórico, vendas nova/FUP automáticas, registro do dia, visão geral com KPIs, metas, gráficos, importador da planilha antiga e relatório em PDF/XLSX.
3. Alunos, pagamentos e renovações
4. Resultados (galeria de antes/depois com termo de autorização)
5. Marketing e avaliações
6. Chatbot com IA e conteúdo do site
7. Segurança, LGPD e deploy na Hostinger

Para produção: `npm run build` (gera `public/build`) e aponte o domínio para a pasta `public/`.

## Antes de publicar

- Número do WhatsApp do Davi (`$whatsappUrl` na landing e `$whatsappBase` no chat)
- Links de Política de privacidade, Exclusão de dados e Termos de uso
- As respostas do chat hoje são um roteiro fixo (FAQ por palavras-chave). Uma IA de verdade deve ser chamada
  por uma rota do Laravel, com a chave da API no `.env` — nunca no navegador.

## Design system

| Token           | Valor              | Uso                       |
|-----------------|--------------------|---------------------------|
| `davi-red`      | `#E10600`          | CTAs, destaques           |
| `davi-red-dark` | `#7D0300`          | Bordas dos cards          |
| `davi-silver`   | `#9EA3A9`          | Textos auxiliares         |
| `davi-text`     | `#D6D6D6`          | Texto principal           |
| `davi-card`     | `rgba(6,6,6,0.94)` | Fundo dos cards           |
| `davi-black`    | `#000000`          | Fundo geral               |

Fontes: **Anton** (títulos da landing) e **Poppins** (textos e botões).

---

Desenvolvido por **Studio Matheus de Paulo**.
