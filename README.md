# NBTech Website & Admin

Site institucional + painel admin da NBTech, construído com Laravel 13 e Vite.

## Stack

- Laravel 13 (PHP 8.4+, imagem Docker PHP 8.5)
- Blade + Tailwind CSS + Vite
- PostgreSQL
- DomPDF para documentos (orçamentos, proforma, fatura/recibo)

## Funcionalidades principais

- Website público (home, serviços, portefólio, sobre, contacto)
- Área admin com gestão de:
  - projetos
  - serviços
  - testemunhos
  - mensagens de contacto
  - orçamentos/faturação (com PDF)
- Testemunhos com moderação:
  - submissão pública
  - estados `pending` / `approved`
  - pontuação de 1 a 5 estrelas
  - website da empresa opcional (link clicável no frontend)

## Setup local

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
createdb -h 127.0.0.1 -U postgres nbtech
php artisan migrate
php artisan db:seed
npm run dev
php artisan serve
```

## Testes

```bash
createdb -h 127.0.0.1 -U postgres nbtech_test
php artisan test
```

## Credenciais admin (ambiente local)

Definidas no `.env` (necessárias para `php artisan db:seed`):

- `ADMIN_EMAIL`
- `ADMIN_PASSWORD` (obrigatória; não existe password por defeito)

## Deploy em produção

- Mini PC N100 + Cloudflare Tunnel: `docs/DEPLOY-MINI-PC-CLOUDFLARE.md`
- Dokploy / VPS: `docs/DEPLOYMENT.md`
- Auditoria técnica: `docs/AUDIT-2026-12-26.md`

## Publicação em múltiplos remotos (GitHub/GitLab/Codeberg)

Exemplo:

```bash
git remote add github   <URL_GITHUB>
git remote add gitlab   <URL_GITLAB>
git remote add codeberg <URL_CODEBERG>

git push github main
git push gitlab main
git push codeberg main
```

## Licença

Projeto privado/proprietário da NBTech, salvo indicação em contrário.
