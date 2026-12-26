# Deploy no mini PC N100 + Cloudflare Tunnel

Guia para colocar o site em produção num mini PC (Intel N100) com Docker Compose e
exposição pública através de um Cloudflare Tunnel (sem abrir portas no router).

## 1. Pré-requisitos no mini PC

- Linux com Docker Engine + Docker Compose v2
- `git`
- Conta Cloudflare com o domínio gerido lá
- Acesso ao GitHub com o repositório `nbtech-prox/nbtech_site`

## 2. Clonar o repositório

```bash
git clone git@github.com:nbtech-prox/nbtech_site.git nbtech
cd nbtech
```

## 3. Criar o Cloudflare Tunnel

1. Cloudflare Dashboard → Zero Trust → Networks → Tunnels → **Create a tunnel**
2. Tipo **Cloudflared** → dar um nome (ex.: `nbtech-n100`)
3. Copiar o **token** mostrado
4. Em **Public Hostname**, configurar:
   - Subdomain/Domain: `nbtech.pt` (e/ou `www.nbtech.pt`)
   - Service type: `HTTP`
   - URL: `app:80` (nome do serviço no `docker-compose.yml` + porta interna do Nginx)
5. Guardar.

## 4. Configurar o `.env` de produção

```bash
cd deploy
cp .env.production.example .env
```

Gerar `APP_KEY`:

```bash
docker run --rm php:8.4-cli php -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'
```

Editar `deploy/.env` e preencher obrigatoriamente:

- `APP_KEY` (valor gerado acima)
- `APP_URL` (`https://nbtech.pt` ou `https://www.nbtech.pt` conforme o domínio usado)
- `DB_PASSWORD` (password forte; é a password do PostgreSQL do compose)
- `CLOUDFLARE_TUNNEL_TOKEN` (token do passo 3)
- `MAIL_*` (SMTP do email)
- `INVOICE_COMPANY_*` (dados fiscais reais)
- `ADMIN_PASSWORD` (password forte do admin; usada apenas para criar/resetar no seed)

> O `APP_DEBUG` deve ficar `false`, `SESSION_SECURE_COOKIE=true` e
> `TRUSTED_PROXIES=*` (o contentor só é acessível pela rede Docker do tunnel).

## 5. Subir a stack

```bash
cd deploy
docker compose up -d --build
```

O entrypoint do contentor:
1. valida que `APP_KEY` existe;
2. cria o symlink `public/storage` → `storage/app/public`;
3. faz cache de config/rotas/views/eventos já com as variáveis reais;
4. corre `php artisan migrate --force` (controlado por `RUN_MIGRATIONS=true`);
5. arranca Nginx, PHP-FPM e o queue worker (Supervisor).

## 6. Criar o utilizador admin (primeira vez)

```bash
cd deploy
docker compose exec app php artisan db:seed --force
```

Isto cria o role `admin`, o utilizador configurado em `ADMIN_EMAIL` com
`ADMIN_PASSWORD` e o conteúdo base (`ContentSeeder`). Se só quiseres o admin:

```bash
docker compose exec app php artisan db:seed --class=AdminUserSeeder --force
```

Aceder a `https://nbtech.pt/admin` e fazer login.

> O `AdminUserSeeder` não tem password por defeito: sem `ADMIN_PASSWORD` lança erro.
> Para alterar a password mais tarde: definir `ADMIN_PASSWORD` e
> `ADMIN_FORCE_RESET_PASSWORD=true`, correr o seeder e voltar a colocar `false`.

## 7. Verificação

```bash
curl -I https://nbtech.pt
curl -I https://nbtech.pt/up
docker compose ps
docker compose logs -f app
docker compose logs -f cloudflared
```

Verificar também:
- `/sitemap.xml` e `/robots.txt`
- upload de imagem de projeto/serviço no admin (deve gravar em `storage/app/public`)
- envio de formulário de contacto (deve enfileirar email; worker trata)

## 8. Atualizações

```bash
cd ~/nbtech
git pull
cd deploy
docker compose up -d --build
```

As migrações correm automaticamente no arranque. Uploads ficam no volume
`deploy_app-public-storage` e a BD no volume `deploy_postgres-data`.

## 9. Backups

Exemplo simples (cron diário no mini PC):

```bash
mkdir -p ~/nbtech-backups
cd ~/nbtech/deploy

# Base de dados
docker compose exec -T postgres pg_dump -U nbtech nbtech | gzip > ~/nbtech-backups/db-$(date +%F).sql.gz

# Imagens / media
docker run --rm -v deploy_app-public-storage:/data -v ~/nbtech-backups:/backup alpine \
  tar czf /backup/media-$(date +%F).tar.gz -C /data .
```

Guardar os backups fora do mini PC (ex.: outro disco, Backblaze/B2, rclone).

## 10. Resolução de problemas

- **502 no Cloudflare**: ver `docker compose logs app` e confirmar que o Nginx
  está `Up` e o hostname público aponta para `app:80`.
- **Site sem CSS/JS**: confirmar que o stage `node` do Docker build correu e que
  `public/build/manifest.json` existe no contentor.
- **Erro de ligação à BD**: confirmar `DB_HOST=postgres` (o compose força este
  valor) e que o serviço `postgres` está `healthy`.
- **Emails não chegam**: o envio é feito por fila (`jobs`); confirmar que o
  Supervisor está a correr o `queue-worker` e ver `docker compose logs app`.
- **Uploads grandes**: limites configurados: Nginx `client_max_body_size 40m`,
  PHP `upload_max_filesize=10M`, `post_max_size=40M`.
