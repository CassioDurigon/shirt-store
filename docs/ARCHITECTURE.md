# Arquitetura

Aplicação monolítica Laravel 12, PHP 8.3, MySQL 8, Blade e Bootstrap 5. Sessões e cache em arquivo; sem workers. Assets compilados pelo Vite e servidos estaticamente. Docker apenas local.

## Ambiente local e isolamento de testes
Compose publica somente Nginx em `127.0.0.1:8089`. PHP-FPM e MySQL ficam na rede interna; `mysql_data` preserva os dados operacionais. O perfil `testing` inicia outro servidor MySQL, `mysql-test`, com banco/usuário `loja_test` e armazenamento temporário. O script PowerShell fixa essas credenciais e impede o uso de configuração cacheada da aplicação. `scripts/test-bootstrap.php` rejeita destinos fora da lista permitida antes das migrations de teste. SQLite em memória continua disponível.

O volume Linux `vendor_data` guarda apenas dependências reconstruíveis pelo lockfile; o código e os arquivos de runtime permanecem na pasta compartilhada. Isso reduz o custo de leitura Windows/Linux sem mover os dados. PHP-FPM tem healthcheck de conexão TCP e o Nginx usa o DNS interno do Docker para acompanhar mudanças de endereço. Apenas três containers permanecem no uso normal; o script de testes remove `mysql-test` em `finally`. A homologação de navegador usa serviços temporários separados, removidos após validar.

Scripts de instalação ajustam somente `storage` e `bootstrap/cache`: dono/grupo do FPM, diretórios com setgid e arquivos graváveis pelo grupo. Comandos Artisan de runtime e testes devem executar como `www-data` no Docker, evitando arquivos root que impeçam escrita pelo processo web.

`tests/` é exclusivamente local, ignorado pelo Git a pedido do proprietário. Um clone novo precisa restaurar a suíte/fixtures de um artefato privado para testar; não existe CI. Os scripts não convertem ausência ou falha de testes em sucesso. O deploy sem dependências de desenvolvimento permanece independente da suíte. Os scripts de instalação só geram APP_KEY quando vazia.

## Modelo e limites
- `users`: administradores previamente autorizados; Google ID único, e-mail único, ativo. Sem senha.
- `supplier_products` / `supplier_product_images`: dados originais e disponibilidade observada, sem exclusão automática.
- `products`: apresentação comercial revisada, publicação independente, preço opcional, categoria, clube e tipo. `product_variants`: tamanho e ativo, sem estoque. `product_images`: imagens comerciais externas opcionais, com fallback para fornecedor.
- `product_types`, `categories`, `clubs`, `sizes`: cadastros editáveis. Valores DECIMAL(12,2); aritmética em centavos inteiros.
- `orders`, `order_items`: destinatário privado, total e snapshots imutáveis. Token aleatório de 256 bits; somente hash persistido. Idempotência por nonce de checkout.
- `order_statuses`, `order_status_histories`: status configuráveis; histórico preserva também nome do status, ator e observação interna.
- `settings`: lista permitida de configurações comerciais, nunca secrets.
- `sync_logs`: contadores e erros sanitizados.

## Catálogo
`CatalogProvider` retorna álbuns sem expor HTML. `YupooCatalogProvider` concentra HTTP, paginação limitada e parser. Sincronização usa lock, preserva edição comercial e cria produtos não publicados. Ausentes só são marcados após listagem completa válida; falha ou limite de páginas não equivale a catálogo vazio. Imagens nunca são baixadas. URL de origem limitada a subdomínio Yupoo HTTPS e redirecionamentos HTTP desativados.

Páginas repetidas também invalidam a listagem. A duração inclui a pausa entre requisições e reinicia em cada execução. O cache guarda as últimas tentativas por 30 dias: álbuns com falha avançam a fila para não bloquear lotes posteriores. Lotes incompletos são `partial` (CLI 1), inclusive quando não há erro de HTTP. O lock é liberado mesmo se a criação do log falhar. Nomes/slugs importados respeitam os limites do formulário comercial.

## Compra
Carrinho na sessão contém IDs, tamanho, personalização e quantidade (mínimo 1). Preços sempre recalculados no servidor. Checkout transacional revalida disponibilidade e variantes e compara a cotação exibida, evitando alteração silenciosa de preço. Pedido guarda snapshots de preço, adicional, modelo, imagem e tamanho. Total não inclui frete posterior: informado antes da confirmação. Nenhum pagamento é processado.

Mutações do carrinho, abertura e envio do checkout usam bloqueio de sessão. Item indisponível redireciona a revisão para o carrinho, sem ciclo de redirects. Dados malformados são rejeitados pela validação antes da normalização. O DemoSeeder usa preços específicos dos seus produtos e preserva preços padrão já configurados.

Acompanhamento por token mostra apenas itens, valores e histórico público de status. Não mostra destinatário, endereço, CPF, telefone, e-mail nem observações internas. Respostas privadas não são armazenadas em cache e não enviam Referer.

O Nginx condiciona access logs à URI original via `map`, preservando a exclusão de tokens/callbacks após redirects internos para `index.php`. O mesmo cuidado é necessário em proxies externos. Configurações são gravadas em transação; imagens comerciais têm limite de 2048 bytes por URL e tamanhos inativos não são aceitos em novos salvamentos.

## Administração
Google OAuth via Socialite com state de sessão. Exige e-mail verificado e administrador ativo previamente cadastrado por comando. Google ID vinculado no primeiro login; alterações de identidade são recusadas. Todas as rotas administrativas têm middleware de autorização; mutações usam CSRF e validação. Cadastro de administradores somente CLI.

A vinculação Google exige subject/e-mail presentes e bloqueia a linha do administrador durante a transação, impedindo duas primeiras vinculações concorrentes. Nenhum bypass de autenticação foi acrescentado.

## Evolução
Variantes são o ponto de extensão para estoque, reserva e pronta entrega. Futuro módulo de lotes deve relacionar itens a compras do fornecedor sem alterar snapshots. Pagamentos futuros devem usar adapter `PaymentGateway` e eventos idempotentes separados do checkout. Login de clientes deve usar uma entidade/permissão distinta dos administradores e associação verificada dos pedidos. Nada disso é implementado nesta versão.
