# SESSION CONTEXT (NBTech)

Última atualização: 2026-12-26

## Como retomar rápido
1. Abrir este ficheiro: `docs/SESSION_CONTEXT.md`
2. Ler a auditoria completa: `docs/AUDIT-2026-12-26.md`
3. Dizer: `Continuar a partir do SESSION_CONTEXT`
4. Opcional: indicar prioridade (PDF, admin, frontend, deploy, testes)

## Estado atual resumido
- Projeto Laravel 13 (PHP 8.4+; imagem Docker PHP 8.5) com painel admin funcional e website público ativo.
- PostgreSQL, Blade + Tailwind CSS v4 + Alpine.js + Vite, DomPDF, Fortify, Spatie Permission/MediaLibrary.
- Módulo de orçamentos/faturação (`draft`/`emitted`/`paid`/`cancelled`, numeração transacional em `document_sequences`, soft deletes, transições explícitas) e testemunhos com moderação (`pending`/`approved`).
- Auditoria completa concluída em 2026-12-26 (ver `docs/AUDIT-2026-12-26.md`).
- Deploy preparado para mini PC N100 + Cloudflare Tunnel (`docs/DEPLOY-MINI-PC-CLOUDFLARE.md`, `docker-compose.yml` na raiz).
- Serviço instalado na N100 em 2026-12-26: `/home/nbtech/nbtech`, projeto Docker `nbtech`, porta host `8082`, PostgreSQL 18 próprio, auto-deploy `/home/nbtech/nbtech-deploy.sh` (cron `*/2`) e backups no disco externo em `/mnt/salonos-backups/nbtech` (BD + imagens, cron 03:35; teste de restauro semanal domingo 04:45). Cloudflare: `nbtech.pt` e `www.nbtech.pt` já publicados via túnel `salonos-n100` → `http://192.168.1.100:8082`; `www` redireciona para `nbtech.pt`.

## Itens concluídos em 2026-12-26
- Stack atualizada em 2026-12-26: Laravel 13.49, PHP 8.5 (imagem Docker), Node 24, Vite 8, Tailwind 4.3, Alpine 3.17, PostgreSQL 18, PHPUnit 13.
- Docker: `.dockerignore`, `docker/entrypoint.sh` (config cache em runtime, `storage:link`, migrações),
  `docker/php.ini` (uploads 10M/40M, opcache), extensões `exif`/`gd`, correção do `COPY` do Vite no stage node,
  HEALTHCHECK e rebuild validado localmente.
- Nginx: `client_max_body_size 40m`, headers de segurança em `deploy/nginx/security-headers.conf`
  (incluindo CSP/HSTS/Permissions-Policy) e correção da herança de `add_header` nos estáticos.
- Dependências: `composer update` (0 avisos em `composer audit`), remoção do `axios` não usado,
  `npm audit fix` (0 vulnerabilidades).
- Segurança/config: `trustProxies` via `TRUSTED_PROXIES`, `SESSION_SECURE_COOKIE` default seguro com HTTPS,
  validação de URLs restrita a `http,https`, JSON-LD com `JSON_HEX_*`, CSP, admin `noindex`.
- Auth: reset de password ativo via Fortify (`auth/forgot-password`, `auth/reset-password`), seeder admin
  sem password por defeito (`config/admin.php`, exige `ADMIN_PASSWORD`).
- Frontend/UI: header sticky (corrige sobreposição da barra superior), H1 da home maior, acentos/copy PT corrigidos,
  tema sem duplo `init`, botão "Sistema", script pré-paint, fallback sem JS para `data-reveal`,
  favicon/apple-touch-icon, labels acessíveis nos forms admin, empty states nas tabelas.
- SEO: `og:image`/`twitter:image` renderizados, título de projeto sem `| NBTech` duplicado,
  canonical com paginação, sitemap.xml e robots.txt dinâmicos, JSON-LD de projetos.
- Lógica: galeria de projetos substitui a anterior + transação + uploads diretos; numeração de documentos
  atómica; estado/tipo protegidos após emissão; delete só de rascunhos; pesquisa case-insensitive no PostgreSQL;
  emails em fila (`ShouldQueue`); notificação de testemunhos; N+1 de media corrigido; `MediaUrl` centralizado.
- BD: novas migrações `document_sequences` e índices/soft deletes (`quotes`, `quote_items`, `contact_messages`,
  `testimonials`).
- Testes: 69 testes a passar (suite completa)
- Email: **SMTP Polpo Mail** (`mx.polpomail.com:465`, `MAIL_SCHEME=smtps`) com 3 mailers:
  `smtp` (contato@ — contacto/testemunhos), `orcamento` (orcamento@ — pedidos de orçamento)
  e `geral` (geral@ — envio de PDFs por email no admin). Email fiscal dos PDFs: `geral@nbtech.pt`.
  **Nunca usar Brevo neste projeto** — o Brevo é pago e é exclusivo do `nbtechgest`
  (`encomendas@nbtech.pt`).
  - O username é `contato@nbtech.pt` (sem “c”) — confirmado via API `/api/v1/me`.
  - Os 3 tokens de acesso do site estão no `.env` da N100 e os envios de contacto, orçamento e PDF foram testados com sucesso.
  - O email do utilizador admin é `nuno.batista@nbtech.pt` (alterado em 2026-12-27).
  - O endpoint público redireciona `www.nbtech.pt` → `nbtech.pt` via `RedirectWwwToCanonical`.
  - Existe teste de restauro de backups (`deploy/restore-test.sh`), agendado semanalmente na N100.
  - Token de acesso da caixa `contato@nbtech.pt` já está configurado na N100 e o envio foi testado com sucesso (formulário de contacto + queue worker).
  - Faltam os tokens das caixas `orcamento@nbtech.pt` e `geral@nbtech.pt`; enquanto não existirem, os mailers `orcamento` e `geral` fazem fallback para o `contato@` (envio funciona sem erro de autenticação).
  - O Polpo Mail não aceita a password da conta em SMTP (usa token `pm_...` com scope `send`, criado em Settings › Access tokens) e bloqueia a rede 10 minutos após uma tentativa falhada., incluindo novos testes de orçamentos, media, SEO,
  password reset, seeder, pesquisa case-insensitive e validação PT.
- Documentação: `.env.example`, `README.md`, `AGENTS.md`, `docs/DEPLOYMENT.md`,
  `docs/DEPLOY-MINI-PC-CLOUDFLARE.md`, `deploy/.env.production.example`.
- Email: **SMTP Polopmail** (`mx.polpomail.com:465`, `MAIL_SCHEME=smtps`) com 3 mailers:
  `smtp` (contacto@ — contacto/testemunhos), `orcamento` (orcamento@ — pedidos de orçamento)
  e `geral` (geral@ — envio de PDFs por email no admin). Email fiscal dos PDFs: `geral@nbtech.pt`.
  **Nunca usar Brevo neste projeto** — o Brevo é pago e é exclusivo do `nbtechgest`
  (`encomendas@nbtech.pt`). Falta preencher os tokens de acesso (`pm_...`, scope Send) de cada caixa no `.env` da N100 (o Polpo Mail não aceita a password da conta em SMTP; bloqueia a rede 10 minutos após uma tentativa falhada).

## Como correr os testes localmente
O `phpunit.xml` usa PostgreSQL (`nbtech_test`, user `postgres`, password vazio).
Se a tua BD local pedir password, passa as variáveis no ambiente (têm prioridade sobre o phpunit.xml):

```bash
DB_HOST=127.0.0.1 DB_PORT=5432 DB_USERNAME=postgres DB_PASSWORD=tua_password php artisan test
```

## Pendentes / próximos passos possíveis
- Configurar o mini PC N100 + Cloudflare Tunnel seguindo `docs/DEPLOY-MINI-PC-CLOUDFLARE.md`.
- Definir backups automáticos (exemplo no guia de deploy) e testar restauro.
- Opcional: 2FA (colunas existem na BD, feature não está ligada; requer views de dois fatores).
- Opcional: substituir as imagens externas de fallback de galeria (`config/frontend_content.php`) por media local.
- Opcional: adicionar E2E/coverage e Larastan.

## Fontes de contexto detalhado
- Auditoria: `docs/AUDIT-2026-12-26.md`
- Sessão antiga: `docs/session-2026-03-08.md`
- Estado macro: `docs/ESTADO-PROJETO.md`
- Deploy mini PC: `docs/DEPLOY-MINI-PC-CLOUDFLARE.md`
- Deploy Dokploy/VPS: `docs/DEPLOYMENT.md`

## Checklist de arranque em nova sessão
- Ler este ficheiro e a auditoria.
- Verificar estado git (`git status`).
- Validar ambiente local (dependências, `.env`, BD, Redis).
- Executar teste rápido: `php artisan test` (ajustando as variáveis DB se necessário).
