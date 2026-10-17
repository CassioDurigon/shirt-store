# Loja de camisas

Laravel 12, PHP 8.3+, MySQL 8, Blade e Bootstrap. Pedidos sob encomenda, com nome e WhatsApp; entrega e pagamento são combinados fora do site.

## Executar localmente

Requer Docker Desktop. No PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/setup-local.ps1
```

Acesse http://localhost:8089. O setup preserva `.env`, APP_KEY e dados. Não adiciona produtos de demonstração nem autoriza administradores.

Configure Google OAuth no `.env`: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` e `GOOGLE_REDIRECT_URI=http://localhost:8089/auth/google/callback`. Cadastre exatamente essa URI no cliente Google e autorize seu e-mail:

```powershell
docker compose exec -u www-data app php artisan admin:authorize seu-email@gmail.com
docker compose exec -u www-data app php artisan config:clear
```

Para iniciar/parar: `docker compose up -d --wait` / `docker compose stop`. Não use `down -v`: remove o banco. Os serviços permanentes são app, Nginx, MySQL e import-worker.

## Operação

- Produtos importados entram não publicados. Revise tipo, preço, tamanhos e imagens antes de publicar.
- Em **Tipos**, ajuste **Ordem** e salve: menores números aparecem primeiro na home e no catálogo.
- O catálogo mostra tipos ativos e prioriza destaques dentro dos filtros escolhidos.
- Configurações: identidade, favicon preenchido, cor primária, personalização e informações da home.
- Checkout: nome, WhatsApp e aceite dos termos. Preços são calculados no servidor; envio duplicado é bloqueado. Guarde o link de acompanhamento.
- O único status inicial cadastrado é “Pedido recebido”; crie as próximas etapas no painel.
- Importação: URL Yupoo e limites ficam em **Importação**. Produtos existentes são ignorados. Mantenha o worker ativo; lotes grandes podem levar horas. Nenhuma mensagem é enviada automaticamente ao cliente.

## Frontend e ícones

```powershell
npm ci
npm run build
```

O build gera `config/favicon-icons.php` a partir de **Font Awesome Free Solid** e os assets em `public/build`. Versione ambos, os lockfiles e a licença em `docs/licenses`. Os ícones são locais, preenchidos e usam a cor primária. Não desenhe substitutos manualmente. Bootstrap Icons atende os demais controles.

## Verificação

```powershell
powershell -ExecutionPolicy Bypass -File scripts/test-mysql.ps1
docker compose exec app composer validate --strict
docker compose exec app composer audit
npm audit
npm run build
```

A suíte usa somente `mysql-test/loja_test`, temporário e isolado. Nunca execute `migrate:fresh` no banco da loja. `/tests/` e `.qa/` são ignorados por opção anterior do projeto; preserve uma cópia privada para reproduzir a validação em outro computador. Testes de navegador e relatório: [docs/VALIDATION.md](docs/VALIDATION.md).

Execute Artisan de runtime como `www-data`. Se houver erro de permissão: `docker compose exec app sh scripts/fix-permissions.sh`.

## Produção

Ubuntu 26.04.1 LTS, PHP 8.5-FPM e MySQL 8.4, sem Docker. Siga [producao.md](producao.md); resultados e limites em [docs/COMPATIBILITY.md](docs/COMPATIBILITY.md). O Docker local permanece em PHP 8.3/MySQL 8.0. Exporte um banco atualizado; dumps antigos não refletem as últimas despublicações e configurações. Antes de abrir vendas, revise os textos provisórios de termos/privacidade e publique os produtos desejados.
