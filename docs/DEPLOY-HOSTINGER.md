# Publicar na Hostinger (hospedagem compartilhada)

Domínio: **davixavierconsultoria.com.br**. Este guia funciona **sem SSH**, que pode não existir no plano mais barato. Com SSH, os comandos são os mesmos e rodam direto no terminal.

O site vai em duas pastas dentro de `domains/davixavierconsultoria.com.br/`:

```
domains/davixavierconsultoria.com.br/
├── laravel/        ← o sistema (código, .env, fotos privadas). NÃO fica acessível pela web.
└── public_html/    ← só o que o navegador pode ver (index.php, imagens, CSS/JS).
```

---

## 1. Preparar a hospedagem (uma vez)

No **hPanel**:

1. **PHP**: *Avançado → Configuração do PHP* → versão **8.3** (ou mais nova). Em *Extensões PHP*, deixe ligadas: `gd`, `pdo_mysql`, `mbstring`, `fileinfo`, `intl`, `zip`.
2. **SSL (https)**: *Segurança → SSL* → instalar o certificado grátis no domínio. Espere ficar "Ativo".
3. **Banco de dados**: *Bancos de dados → MySQL* → crie um banco e um usuário. Anote **nome do banco**, **usuário** e **senha**. Na Hostinger, o nome e o usuário começam com `u123456789_`.

## 2. Gerar o pacote (no seu computador)

Na pasta do projeto:

```bash
php artisan app:deploy-package
```

O comando roda `npm run build` e o `composer install` de produção, e cria o arquivo `storage/app/deploy/davixavier-AAAA-MM-DD-HHMMSS.zip`. O zip não leva `.env`, banco de dados, testes nem fotos.

Só na **primeira vez**, gere também a chave do app e guarde o resultado (é algo como `base64:...`):

```bash
php artisan key:generate --show
```

## 3. Enviar (Gerenciador de Arquivos)

1. Abra *Arquivos → Gerenciador de Arquivos* e entre em `domains/davixavierconsultoria.com.br/`.
2. **Só na primeira vez**: apague o conteúdo padrão de `public_html` (por exemplo `default.php`).
3. Envie o `.zip` para `domains/davixavierconsultoria.com.br/`, clique com o botão direito e escolha **Extrair** ali mesmo. Devem aparecer as pastas `laravel/` e `public_html/`.
4. Apague o `.zip` do servidor.

## 4. Criar o `.env` (só na primeira vez)

Em `laravel/`, crie o arquivo `.env` com o conteúdo de [`.env.production.example`](../.env.production.example) e preencha:

| Campo | O que colocar |
|---|---|
| `APP_KEY` | o `base64:...` do passo 2 |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | o que você anotou no passo 1 |
| `GEMINI_API_KEY` | uma chave **nova**, só para produção (Google AI Studio) |

Nunca coloque o `.env` no Git nem mande por mensagem.

## 5. Rodar a finalização no servidor

O comando `app:after-deploy` faz três coisas: cria e atualiza as tabelas, liga o cache de produção e confere a configuração. Rode **depois de cada envio**.

**Com SSH:**

```bash
cd domains/davixavierconsultoria.com.br/laravel
php artisan app:after-deploy
```

**Sem SSH (Cron Job temporário):**

1. *Avançado → Cron Jobs* → criar um job **personalizado**, para rodar **a cada minuto**, com o comando:
   ```
   /usr/bin/php /home/SEU_USUARIO/domains/davixavierconsultoria.com.br/laravel/artisan app:after-deploy
   ```
   O caminho completo da sua conta (`/home/u123456789/...`) aparece no topo do Gerenciador de Arquivos. Se o log mostrar erro de versão do PHP, troque `/usr/bin/php` por `/opt/alt/php83/usr/bin/php`.
2. Espere 2 minutos e **apague o Cron Job**.
3. Abra `laravel/storage/logs/after-deploy.log`. Cada linha com `✓` está ok; com `✗`, é preciso resolver; com `!`, é recomendado.

## 6. Primeiro acesso ao painel (só na primeira vez)

Crie o usuário do Davi, pelo terminal (SSH) ou por outro Cron Job temporário, como no passo 5:

```
/usr/bin/php /home/SEU_USUARIO/domains/davixavierconsultoria.com.br/laravel/artisan admin:create-user EMAIL_DO_DAVI --name="Davi Xavier" --role=owner --password='SenhaProvisoria@2026'
```

- A senha precisa ter 10 ou mais caracteres, com maiúscula, minúscula, número e símbolo.
- **Apague o Cron Job logo em seguida.**
- Rode também, uma vez, `artisan app:import-site-results`. Esse comando leva para o painel as 6 fotos de antes e depois que estavam fixas na landing. Sem ele, o carrossel de Resultados fica vazio. Se rodar de novo, ele não duplica nada.
- Entre em `https://davixavierconsultoria.com.br/painel` e troque a senha em **Minha conta**, porque a provisória ficou registrada no Cron.

Depois, no painel:
- **Configurações**: WhatsApp, e-mail de contato e CNPJ, que aparecem na política de privacidade.
- **Chatbot**: confira se a chave aparece como "Configurada".
- **Conteúdo do site**: confira o que vai para a landing.

## 7. Atualizar o site depois

Repita os passos **2, 3 e 5**. Não apague a pasta `laravel/` nem o `.env`: o zip só substitui o código. As fotos e termos (`laravel/storage/app/private`) e o banco continuam intactos.

## Backup

- O hPanel faz backups automáticos. A frequência depende do plano; confira em *Arquivos → Backups*.
- **Uma vez por mês**, baixe:
  - o banco: *Bancos de dados → phpMyAdmin → Exportar*;
  - a pasta `laravel/storage/app/private`, onde ficam as fotos de antes/depois e os termos assinados.

Guarde num lugar seguro: são dados pessoais.

## Problemas comuns

| Sintoma | Causa provável |
|---|---|
| Página "Algo deu errado" (erro 500) | Veja o arquivo mais novo em `laravel/storage/logs/`. Geralmente é o `.env` (banco ou `APP_KEY`). |
| Site sem estilo | Falta `public_html/build`: gere o pacote de novo com `app:deploy-package`. |
| "Página expirada" (419) ao entrar | `APP_URL` precisa ser `https://...`, e o SSL precisa estar ativo. |
| Mudou o `.env` e nada aconteceu | O cache de produção guarda a configuração: rode o `app:after-deploy` de novo. |
| "This command is prohibited" | É proposital: em produção, comandos que apagam o banco (`migrate:fresh`, `db:wipe`) são bloqueados. |
