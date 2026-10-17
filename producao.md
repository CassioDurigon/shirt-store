# Produção — Ubuntu 26.04.1 LTS / Oracle Cloud

ssh -i ""C:\Users\227975\Documents\chave-ofertas.key"" ubuntu@134.65.31.67

PHP 8.5-FPM, Nginx e MySQL 8.4; sem Docker na VPS. Exemplos usam `/var/www/loja`, usuário de deploy `ubuntu` e domínio `loja.exemplo.com`. Substitua pelos seus valores. Este roteiro não executa o deploy.

## 1. Preparar

- Aponte o DNS para a VPS. Libere 80/443 na Oracle e no firewall do sistema; restrinja SSH ao seu IP. Não exponha MySQL ou PHP-FPM nem apague regras existentes da Oracle.
- No computador: `npm ci`, `npm run build` e a suíte MySQL do README. Envie todos os fontes novos, migrations, lockfiles, `config/favicon-icons.php` e `public/build`; nunca `.env`, dumps ou relatórios privados.
- Aguarde importações terminarem, suspenda alterações no painel e exporte o banco atual: `powershell -ExecutionPolicy Bypass -File scripts/export-database.ps1`. Transfira SQL e `.sha256` por SCP. Dumps antigos podem republicar produtos e restaurar status removidos.
- Guarde a **mesma APP_KEY** do ambiente de origem por canal privado. Não gere outra ao migrar dados.

Na VPS:

```bash
cat /etc/os-release                 # Ubuntu 26.04.1 LTS (resolute)
dpkg --print-architecture           # amd64 ou arm64
sudo apt update
apt-cache policy php8.5-cli php8.5-fpm mysql-server composer nginx
sudo apt install -y nginx mysql-server mysql-client composer git unzip ca-certificates php8.5-fpm php8.5-cli php8.5-mysql php8.5-mbstring php8.5-xml php8.5-curl php8.5-intl php8.5-zip php8.5-bcmath
php8.5 -v
mysql --version
sudo systemctl enable --now mysql php8.5-fpm nginx
sudo install -d -o ubuntu -g www-data -m 2750 /var/www/loja
git clone SUA_URL_PRIVADA /var/www/loja
cd /var/www/loja
php8.5 /usr/bin/composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
php8.5 /usr/bin/composer check-platform-reqs --no-dev
test -f .env || cp .env.example .env
rm -f public/hot
```

Pacotes confirmados nos repositórios oficiais `resolute`, `resolute-updates` e `resolute-security` (incluindo `universe`). Se não houver candidato, revise `/etc/apt/sources.list.d/ubuntu.sources`: habilite `universe` mantendo a mesma distribuição. Não use PPA, repositório de outra versão nem MySQL externo. Confirme candidatos PHP **8.5** e MySQL **8.4** antes de instalar.

OPcache é integrado ao PHP 8.5: não instale `php8.5-opcache` nem adicione `zend_extension=opcache.so`. Os pacotes acima cobrem PDO/MySQL, cURL, DOM/XML, mbstring, intl e ZIP; JSON, OpenSSL, Ctype, Fileinfo, Tokenizer, Session e PCRE vêm com PHP. `pcntl`/`posix` precisam estar disponíveis no CLI do worker. SQLite é necessário apenas para testes SQLite. Node/npm não são necessários na VPS quando `public/build` vem pronto.

## 2. Banco e ambiente

Crie banco e usuário dedicado via `sudo mysql`:

```sql
CREATE DATABASE loja CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'loja'@'localhost' IDENTIFIED WITH caching_sha2_password BY 'SUBSTITUA_POR_SENHA_FORTE';
GRANT ALL PRIVILEGES ON loja.* TO 'loja'@'localhost';
```

Restaure somente em banco **novo/vazio**, nunca por cima de pedidos recebidos:

```bash
cd ~
chmod 600 loja-AAAAMMDD-HHMMSS.sql*
sha256sum -c loja-AAAAMMDD-HHMMSS.sql.sha256
mysql -u loja -p --default-character-set=utf8mb4 loja < loja-AAAAMMDD-HHMMSS.sql
```

Edite `/var/www/loja/.env`:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://loja.exemplo.com
APP_KEY=base64:MESMA_CHAVE_DA_ORIGEM
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=loja
DB_USERNAME=loja
DB_PASSWORD="SENHA_FORTE"
SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
LOG_LEVEL=warning
GOOGLE_CLIENT_ID=SEU_CLIENT_ID
GOOGLE_CLIENT_SECRET=SEU_CLIENT_SECRET
GOOGLE_REDIRECT_URI=https://loja.exemplo.com/auth/google/callback
YUPOO_SCHEDULE_ENABLED=false
```

No Google, cadastre exatamente a URI acima e permita o acesso do administrador. Mantenha MySQL escutando apenas localmente (inclusive porta 33060, se habilitada). Use `caching_sha2_password`; não habilite `mysql_native_password`, desativado por padrão no MySQL 8.4. Restaure somente o banco da aplicação, sem tabelas de sistema/usuários da versão 8.0. O cache de imagens pode ocupar vários GB; monitore disco e memória.

## 3. Permissões e aplicação

```bash
cd /var/www/loja
sudo chown -R ubuntu:www-data .
sudo find . -type d -exec chmod 2750 {} +
sudo chmod -R u=rwX,g=rX,o= .
sudo chmod 640 .env
sudo chown -R www-data:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 2770 {} +
sudo find storage bootstrap/cache -type f -exec chmod 660 {} +
sudo install -m 644 docs/php85-production.ini /etc/php/8.5/cli/conf.d/99-loja.ini
sudo install -m 644 docs/php85-production.ini /etc/php/8.5/fpm/conf.d/99-loja.ini
sudo install -m 644 docs/php85-fpm-pool.conf /etc/php/8.5/fpm/pool.d/zz-loja.conf
sudo php-fpm8.5 -t
sudo systemctl restart php8.5-fpm
sudo -u www-data php8.5 artisan migrate --force
sudo -u www-data php8.5 artisan admin:authorize seu-email@gmail.com
sudo -u www-data php8.5 artisan optimize
```

O dump já contém os cadastros: não rode DemoSeeder, `migrate:fresh` ou comandos de publicação em lote. Instalação sem dump: gere APP_KEY uma única vez, rode migrations e `db:seed --force` antes dos caches. O usuário web só deve escrever em `storage` e `bootstrap/cache`. O pool fornecido começa com dois processos sob demanda; ajuste à RAM restante após MySQL e worker. Não desabilite `pcntl_*`/`posix_*` no CLI. `.env` fica legível por `www-data`, mas nunca acessível pelo Nginx.

## 4. HTTPS e worker

Copie `docs/nginx-http-example.conf` para `/etc/nginx/sites-available/loja`, ajuste o domínio e habilite um link em `sites-enabled`. Execute `sudo nginx -t` e `sudo systemctl reload nginx`; depois instale o certificado:

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d loja.exemplo.com
sudo certbot renew --dry-run
```

Use [docs/nginx-example.conf](docs/nginx-example.conf) como configuração final, ajustando domínio, certificado e socket. Ela oculta arquivos privados e evita registrar tokens de acompanhamento/OAuth. Valide com `sudo nginx -t` antes de recarregar. Se usar proxy/CDN, aplique a mesma proteção aos logs.

```bash
sudo install -m 644 /var/www/loja/docs/loja-import.service /etc/systemd/system/loja-import.service
sudo systemd-analyze verify /etc/systemd/system/loja-import.service
sudo systemctl daemon-reload
sudo systemctl enable --now loja-import
```

Use **um worker**. `retry_after=259200` comporta lotes longos; não reduza sem rever o prazo do importador. `--max-time=3600` recicla entre tarefas, sem interromper a atual. O agendador automático fica desligado; importações do painel funcionam via worker. Em VPS pequena, comece com lotes menores e ajuste os limites de PHP-FPM à RAM disponível.

## 5. Conferir e atualizar

- Confira HTTPS, favicon/cor, home, catálogo e login Google real. Verifique que somente os produtos desejados estão publicados.
- Faça um pedido identificado como teste: nome + WhatsApp, preços/personalização, acompanhamento e atualização pelo painel. O único status padrão é “Pedido recebido”.
- Revise os textos provisórios em `resources/views/store/legal.blade.php`, contatos e condições comerciais antes de abrir vendas.
- Confira `sudo -u www-data php8.5 artisan migrate:status`, `/up`, `systemctl status php8.5-fpm nginx mysql loja-import`, `journalctl -u loja-import`, disco, memória e logs. Execute uma importação pequena e confirme conclusão no painel. A homologação local não valida DNS, TLS ou credenciais reais da VPS.
- Guarde backups do SQL e da APP_KEY fora da VPS e teste a restauração em banco separado.

Atualizações: faça backup; aguarde o fim das importações e pare o worker; use `artisan down`; instale a versão e assets testados; rode Composer sem dev, migrations e `optimize` como acima; recarregue PHP-FPM, inicie o worker e execute `artisan up`. Preserve `.env` e APP_KEY. Não sobrescreva código enquanto um job estiver executando.

Rollback: preserve antes o banco atual e volte ao código/assets compatíveis. Nunca restaure um dump antigo sobre pedidos novos; use banco separado e considere mudanças de esquema.

Validação desta migração e limitações: [docs/COMPATIBILITY.md](docs/COMPATIBILITY.md).

Referências: [pacotes PHP do Ubuntu](https://packages.ubuntu.com/resolute/php/), [MySQL do Ubuntu](https://packages.ubuntu.com/resolute/mysql-server), [migração PHP 8.5](https://www.php.net/manual/en/migration85.incompatible.php), [deploy Laravel](https://laravel.com/docs/12.x/deployment), [Font Awesome por pacote](https://docs.fontawesome.com/web/setup/packages). Resultados locais e limites: [docs/VALIDATION.md](docs/VALIDATION.md).
