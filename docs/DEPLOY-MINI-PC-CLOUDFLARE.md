# Deploy no mini PC N100 (`salonos-server`) + Cloudflare Tunnel

Este projeto segue a mesma lógica dos outros projetos já existentes no
`salonos-server` (`/home/nbtech/nbtechgest` e `/opt/salonos`), em pastas, portas,
volumes e bases de dados totalmente separadas.

## Arquitetura

```
Cloudflare (DNS/TLS/WAF)
  └─ túnel Cloudflare `salonos-n100` (cloudflared do projeto salonos; NÃO tocar)
       ├─ salons.nbtech.pt → http://nginx:80          (salonos, existente)
       ├─ gest.nbtech.pt   → http://192.168.1.100:8081 (nbtechgest, existente)
       └─ nbtech.pt         → http://192.168.1.100:8082 (este projeto)
            └─ nbtech-app-1 :80 (Docker: Nginx + PHP-FPM + Supervisor + queue worker)
                 └─ nbtech-db-1 (PostgreSQL 18, volume próprio, sem porta no host)
```

- Projeto Docker Compose: `nbtech`
- Diretório na N100: `/home/nbtech/nbtech`
- Porta no host: **8082** (8080 = salonos, 8081 = nbtechgest)
- Base de dados: contentor e volume próprios (`db-data`), sem porta exposta
- Imagens/uploads: volume Docker `app-public-storage` (`/var/www/html/storage/app/public`)
- Repositório GitHub: `git@github.com:nbtech-prox/nbtech_site.git`
- Chave SSH na N100: `/home/nbtech/.ssh/id_ed25519_github`

## Primeira instalação na N100

```bash
# 1. Clonar
git clone git@github.com:nbtech-prox/nbtech_site.git /home/nbtech/nbtech
cd /home/nbtech/nbtech

# 2. Criar .env (nunca vai para o git)
cp deploy/.env.production.example .env
chmod 600 .env

# 3. Gerar APP_KEY e editar .env com os dados reais:
docker run --rm php:8.5-cli php -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'
#    - APP_KEY (valor gerado)
#    - DB_PASSWORD (password forte; é a password do PostgreSQL)
#    - ADMIN_EMAIL / ADMIN_PASSWORD (para criar o admin)
#    - MAIL_* (SMTP real; se ficar MAIL_MAILER=log os emails só ficam no log)
#    - INVOICE_COMPANY_* (dados fiscais reais)
#    - APP_URL=https://nbtech.pt
#    - SESSION_SECURE_COOKIE=true
#    - TRUSTED_PROXIES=*

# 4. Subir
docker compose up -d --build
docker compose ps

# 5. Criar admin (só na primeira vez)
docker compose exec app php artisan db:seed --class=AdminUserSeeder --force

# 6. Testar localmente
curl -I http://127.0.0.1:8082/
curl -sS http://127.0.0.1:8082/up
```

O entrypoint do contentor (`docker/entrypoint.sh`) corre em cada arranque:
1. valida que `APP_KEY` existe;
2. cria o symlink `public/storage` → `storage/app/public`;
3. executa `php artisan optimize` (cache de config/rotas/views/eventos com as variáveis reais);
4. executa `php artisan migrate --force` quando `RUN_MIGRATIONS=true` (default);
5. arranca Nginx, PHP-FPM e o queue worker via Supervisor.

## Email (Brevo API — mesmo mecanismo do nbtechgest)

O `nbtechgest` envia emails pela API transacional da Brevo
(`POST https://api.brevo.com/v3/smtp/email`) com `BREVO_API_KEY`.
Este projeto usa o mesmo mecanismo: transporte `brevo` registado em
`app/Providers/AppServiceProvider.php` e configurado em `config/mail.php`
(`mailers.brevo`), com recurso a `symfony/brevo-mailer`.

Configuração no `.env` da N100:

```env
MAIL_MAILER=brevo
BREVO_API_KEY=<mesma chave usada no nbtechgest>
MAIL_FROM_ADDRESS=geral@nbtech.pt
MAIL_FROM_NAME=NBTech
CONTACT_RECIPIENT_EMAIL=contacto@nbtech.pt
BUDGET_RECIPIENT_EMAIL=orcamento@nbtech.pt
TESTIMONIAL_RECIPIENT_EMAIL=contacto@nbtech.pt
INVOICE_COMPANY_EMAIL="geral@nbtech.pt"
```

- Caixas existentes em `nbtech.pt` (Polopmail): `contacto@nbtech.pt`,
  `geral@nbtech.pt`, `orcamento@nbtech.pt`, `suporte@nbtech.pt`,
  `nuno.batista@nbtech.pt`.
- O envio já foi testado com o remetente `geral@nbtech.pt` pela API da Brevo.
- Alternativa (não usada): SMTP do Polopmail em `mx.polpomail.com:465`
  (`MAIL_SCHEME=smtps`, TLS implícito) com uma password/app password da caixa;
  as contas têm 2-step verification ativa.

## Cloudflare (adicionar apenas a rota nova)

O túnel `salonos-n100` já existe e já serve `salons.nbtech.pt` e `gest.nbtech.pt`.
Não alterar essas rotas.

1. Cloudflare Dashboard → **Zero Trust** → **Networks** → **Tunnels** → `salonos-n100`
2. **Routes** → **Add route**
   - Hostname: `nbtech.pt`
   - Service type: `HTTP`
   - Service URL: `192.168.1.100:8082`
3. Se necessário criar o registo DNS, adicionar em **DNS → Records**:
   - Type `CNAME`, Name `nbtech.pt` (apex; a Cloudflare faz flattening), Target
     `<tunnel-id>.cfargotunnel.com`, Proxy **Proxied** (nuvem laranja).
   - O Cloudflare normalmente cria automaticamente o CNAME ao criar a rota.
4. Opcional: repetir para `www.nbtech.pt` e criar Redirect Rule `www.nbtech.pt` → `https://nbtech.pt`.
5. Recomendado: SSL/TLS em **Full (strict)** e **Always Use HTTPS**.

Verificação pública:

```bash
curl -I https://nbtech.pt
curl -sS https://nbtech.pt/robots.txt
curl -sS https://nbtech.pt/sitemap.xml | head
```

## Atualização automática (GitHub → N100)

O fluxo é igual ao `nbtechgest`:
**alterar no PC → commit → `git push origin main` → o cron da N100 deteta o commit
em até 2 minutos, faz `git reset --hard origin/main` e `docker compose up -d --build`.**

Instalar o script de deploy:

```bash
cp /home/nbtech/nbtech/deploy/auto-deploy.sh /home/nbtech/nbtech-deploy.sh
chmod +x /home/nbtech/nbtech-deploy.sh
```

Adicionar ao crontab do utilizador `nbtech` (mantendo as linhas existentes do nbtechgest):

```cron
*/2 * * * * /home/nbtech/nbtech-deploy.sh >/dev/null 2>&1
```

O `.env` não está no repositório, por isso o `git reset --hard` nunca o apaga.
Log do deploy: `/home/nbtech/nbtech/deploy.log`.

Execução manual:

```bash
/home/nbtech/nbtech-deploy.sh
tail -20 /home/nbtech/nbtech/deploy.log
```

## Backups

Script em `/home/nbtech/nbtech/deploy/backup.sh`, com destino
`/home/nbtech/nbtech-backups` (fora de `/mnt/salonos-backups`, que pertence ao
utilizador `root` e é usado pelos backups do salonos/nbtechgest).

- Dumps `pg_dump --format=custom` com retenção de 30 dias.
- Cópia offsite opcional: definir `R2_BACKUP_REMOTE` no `.env` (ex.: `r2:nbtech-backup`)
  e ter as credenciais rclone com acesso a esse bucket. Como as credenciais atuais do
  rclone são limitadas ao bucket `nbtechgest-backup`, a cópia offsite só corre quando
  for criado um bucket/credencial próprios.
- Agendar no crontab (exemplo diário às 03:35):

```cron
35 3 * * * /home/nbtech/nbtech/deploy/backup.sh >/dev/null 2>&1
```

- Restauro de exemplo:

```bash
cd /home/nbtech/nbtech
docker compose exec -T db createdb -U nbtech nbtech_restore_test
docker compose exec -T db pg_restore -U nbtech -d nbtech_restore_test < ~/nbtech-backups/nbtech-XXXX.dump
docker compose exec -T db dropdb -U nbtech nbtech_restore_test
```

## Comandos úteis

```bash
cd /home/nbtech/nbtech
docker compose ps
docker compose logs -f app
docker compose logs -f db
docker compose up -d --build
docker compose down        # parar (mantém dados)
docker compose down -v     # DESTRUTIVO: apaga volumes (BD + imagens)
```

## Segurança / notas

- `.env` só existe na N100 (chmod 600); nunca é copiado para a imagem Docker
  (está no `.dockerignore`).
- `admin` fica em `https://nbtech.pt/admin`; 2FA não está ativo (as colunas existem
  na BD mas a feature não está ligada).
- A password do admin pode ser alterada com `ADMIN_FORCE_RESET_PASSWORD=true` +
  `ADMIN_PASSWORD=...` e `docker compose exec app php artisan db:seed --class=AdminUserSeeder --force`.
- A cópia do `.env` da N100 deve ser guardada num gestor de segredos.
