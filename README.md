# Shirt Store: Loja de camisas sob encomenda

Aplicação web completa para venda de camisas sob encomenda: catálogo público, carrinho, checkout simplificado e painel administrativo com importação automática do catálogo do fornecedor.

O cliente escolhe os produtos, finaliza o pedido informando nome e WhatsApp e acompanha o andamento por um link exclusivo. Pagamento e entrega são combinados diretamente com a loja, fora do site, sem gateway de pagamento e sem cadastro de cliente.

<!-- TODO: screenshots da home, catálogo e painel administrativo -->

## Funcionalidades

**Loja (público)**
- Home e catálogo com filtros por tipo, categoria e clube, com destaques priorizados
- Página de produto com tamanhos, personalização e imagens
- Carrinho com cálculo de preços no servidor (inclui adicional por tamanho)
- Checkout com nome, WhatsApp e aceite dos termos; envio duplicado é bloqueado
- Acompanhamento do pedido por link com token, sem login
- Páginas de termos e privacidade, sitemap.xml

**Painel administrativo** (login com Google, apenas e-mails autorizados)
- Pedidos: lista com filtros por etapa/situação, histórico de status, atualização em lote
- Pedido manual para vendas diretas, com itens fora do catálogo
- Montagem da mensagem ao fornecedor (tamanho, quantidade, personalização e link do item), pronta para copiar ou abrir no WhatsApp
- Produtos: revisão e publicação dos itens importados (tipo, preço, tamanhos, imagens)
- Cadastros de tipos, categorias, clubes e tamanhos, com ordenação de exibição
- Configurações da loja: identidade, cor primária, favicon, textos da home e personalização

**Importação de catálogo**
- Sincronização a partir de álbuns do Yupoo, executada em fila por um worker dedicado
- Produtos novos entram **não publicados**, para revisão antes de ir ao ar
- Classificação automática de tipo/clube e tradução dos nomes para português
- Registro de sincronizações (logs) e limites configuráveis de páginas/álbuns

## Stack

- **Backend:** PHP 8.3+, Laravel 12, Laravel Socialite (Google OAuth)
- **Frontend:** Blade, Bootstrap 5, Bootstrap Icons, Font Awesome Free Solid, Vite
- **Banco de dados:** MySQL 8
- **Infra local:** Docker Compose (app PHP-FPM, Nginx, MySQL e worker de importação)
- **Produção:** Ubuntu, PHP-FPM e MySQL sem Docker (roteiro em `docs/producao.md`)

## Como rodar localmente

Pré-requisito: Docker Desktop.

```powershell
# Windows (PowerShell)
powershell -ExecutionPolicy Bypass -File scripts/setup-local.ps1
```

```bash
# Linux/macOS
sh scripts/setup-local.sh
```

O script cria o `.env` a partir do `.env.example` (sem sobrescrever um existente), sobe os containers, instala as dependências, gera a `APP_KEY` se estiver vazia e roda migrations + seed. Acesse **http://localhost:8089**.

Para acessar o painel, configure o Google OAuth no `.env` (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` e `GOOGLE_REDIRECT_URI=http://localhost:8089/auth/google/callback`, cadastrando exatamente essa URI no cliente Google) e autorize seu e-mail:

```bash
docker compose exec -u www-data app php artisan admin:authorize seu-email@gmail.com
docker compose exec -u www-data app php artisan config:clear
```

Iniciar/parar: `docker compose up -d --wait` / `docker compose stop`. Evite `docker compose down -v`: ele apaga o banco local.

Assets do frontend (opcional, já versionados em `public/build`):

```bash
npm ci
npm run build
```

## Estrutura

```
app/
  Catalog/        Importação do fornecedor (provider e parser Yupoo)
  Http/Controllers/  Loja, carrinho, checkout e painel (Admin/)
  Jobs/           Job de importação do catálogo
  Models/         Produtos, variantes, pedidos, status, configurações
  Services/       Carrinho, checkout, fluxo de pedidos, sincronização
database/         Migrations e seeders
docs/             Arquitetura, produção, compatibilidade e validação
resources/views/  Blade da loja e do painel
routes/web.php    Rotas públicas e administrativas
scripts/          Setup local, testes e utilitários
```

## Testes

A suíte automatizada (PHPUnit, MySQL isolado de teste e SQLite em memória) é mantida fora deste repositório por decisão do projeto; os resultados e o escopo da validação estão em `docs/VALIDATION.md` e `docs/COMPATIBILITY.md`. Verificações rápidas:

```bash
docker compose exec app composer validate --strict
docker compose exec app composer audit
npm audit
```

## Licença

Este projeto está licenciado sob a licença MIT. Consulte o arquivo `LICENSE` para mais detalhes.
