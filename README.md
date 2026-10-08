# Onze — loja de camisas sob encomenda

Laravel 12 / PHP 8.3+, MySQL 8, Blade, Bootstrap 5 e Bootstrap Icons. Aplicação tradicional renderizada no servidor, sem SPA, estoque, gateway ou login de clientes. Nome e contatos editáveis no painel; design centralizado em `resources/css/app.css`.

## Início rápido com Docker

Requisitos: Docker Engine/Desktop com Compose v2. Não precisa instalar PHP, Composer ou Node no host para executar a loja: os assets compilados estão incluídos. No VSCode/PowerShell, execute `powershell -ExecutionPolicy Bypass -File scripts/setup-local.ps1`. O script preserva `.env`, APP_KEY e dados existentes; não instala produtos demonstrativos.

```bash
[ -f .env ] || cp .env.example .env
# Edite as senhas locais e as configurações Google no .env.
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php scripts/ensure-key.php
docker compose exec app sh scripts/fix-permissions.sh
docker compose exec -u www-data app php artisan migrate --seed
docker compose exec -u www-data app php artisan db:seed --class=DemoSeeder
# O DemoSeeder é OPCIONAL, somente local/testing.
docker compose exec -u www-data app php artisan admin:authorize seu-email@gmail.com
```

Abra **http://localhost:8089**. Admin: **http://localhost:8089/admin**. `DB_HOST=mysql` no Docker. MySQL não é exposto no host. Portas e volumes são específicos deste Compose. Não use `down -v` se quiser preservar os dados. `sh scripts/setup-local.sh` é a alternativa Linux/macOS. O gerador de chave só atua quando ela está vazia. Para iniciar novamente: `docker compose up -d --wait`. Para parar preservando dados: `docker compose stop`. Para remover containers preservando o volume: `docker compose --profile testing down` (sem `-v`).

### Primeiro acesso ao painel (obrigatório após o setup)

O script `scripts/setup-local.ps1` (ou `scripts/setup-local.sh`) instala dependências, prepara o banco e inicia a loja, mas **não autoriza administradores**. O login exige tanto a configuração Google OAuth quanto a autorização do e-mail no banco deste ambiente.

1. Configure o cliente Google OAuth Web conforme a seção **Google OAuth e administradores** abaixo. No Docker local, use `http://localhost:8089/auth/google/callback` como URI de redirecionamento e preencha `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` e `GOOGLE_REDIRECT_URI` no `.env`.
2. Após editar o `.env`, limpe o cache de configuração local:

   ```powershell
   docker compose exec -u www-data app php artisan config:clear
   ```

3. Autorize a conta que vai administrar a loja (substitua pelo seu e-mail Google):

   ```powershell
   docker compose exec -u www-data app php artisan admin:authorize seu-email@gmail.com
   ```

   Aguarde a mensagem `Administrador autorizado. Entre com a mesma conta Google.`. Apenas preencher `ADMIN_EMAIL` no `.env` não basta: essa variável é usada como padrão quando você executa `admin:authorize` sem informar o e-mail. Os seeders também não criam administradores.

4. Abra **http://localhost:8089/admin/login**, clique no login Google e selecione exatamente a conta autorizada. Após autenticar, você deve entrar no painel `/admin`. Não recarregue um callback antigo; inicie um novo login pela página do painel.

Sem Docker, execute `php artisan config:clear` e `php artisan admin:authorize seu-email@gmail.com` na pasta da aplicação. Use a porta `8000` nas URLs se estiver executando `php artisan serve`. Na VPS, autorize o e-mail também no banco de produção e use `php artisan config:cache` após configurar o `.env`.

#### Login retorna `403 | Conta não autorizada.`

Essa mensagem é emitida pela loja depois de receber a identidade Google. Ela indica que o e-mail não existe como administrador ativo no banco do ambiente, ou que a conta Google recebida diverge da identidade já vinculada a esse administrador.

Para uma conta ainda não cadastrada, execute o comando `admin:authorize` acima com o mesmo e-mail usado no login e tente entrar novamente. O comando também reativa um administrador revogado; não é necessário repeti-lo a cada login ou reinicialização. A autorização fica no banco: um banco novo precisa de nova autorização, e autorizar localmente não autoriza na VPS.

Se o erro persistir, confira a conta selecionada no Google e se o comando foi executado no mesmo ambiente/banco que atende o site. O comando preserva o vínculo Google existente; divergências de identidade precisam ser investigadas, não resolvidas removendo a verificação. Erros exibidos pelo próprio Google antes de voltar à loja devem ser verificados na configuração OAuth, incluindo URI de redirecionamento e usuários de teste quando aplicável.

### Containers e desempenho no Windows

São **três serviços permanentes**: Nginx recebe HTTP e serve assets; `app` executa Laravel com PHP-FPM; MySQL persiste os dados. Laravel precisa de um servidor HTTP: `artisan serve` é uma opção de desenvolvimento, mas este Compose já fornece Nginx/PHP-FPM, compatível com o modelo de produção.

O código continua montado da pasta do VSCode. As dependências do container ficam no volume Linux `vendor_data`, evitando milhares de leituras pelo compartilhamento Windows. A pasta `vendor/` já existente no host foi preservada, mas não é a usada pelo container. Depois de alterar dependências, execute `docker compose exec app composer install`; a VPS continua usando `composer install` normal. Para atualizar também o `vendor/` do editor, use Composer no host ou `docker compose run --rm --no-deps -v ./vendor:/var/www/html/vendor app composer install`.

Medição local em 08/10/2026: home de aproximadamente **5,99 s para 0,38–0,58 s**, com HTTP 200 e os mesmos dados, após mover as dependências. São medições locais, não um benchmark de produção. A documentação do Docker explica o [custo de bind mounts do filesystem Windows](https://docs.docker.com/desktop/features/wsl/best-practices/). O healthcheck espera o PHP-FPM aceitar conexões; o Nginx resolve novamente o endereço do app após recriações.

`mysql-test` só é criado durante testes e o script PowerShell o remove ao terminar, inclusive em caso de falha. Os containers temporários de navegador `qa-app`/`qa-nginx` não fazem parte do Compose de uso normal.

Os seeders normais criam apenas tipos, tamanhos, status, categorias e configurações. Preços padrão começam vazios para revisão comercial. Produtos reais são importados como pendentes. Para testar imediatamente sem fornecedor, execute explicitamente o `DemoSeeder`: quatro produtos fictícios com ilustração SVG identificada. Ele não funciona em produção. Não cria administradores nem contorna Google.

## Sem Docker

Requisitos: PHP 8.3+ (CLI e FPM em produção), extensões PDO MySQL, PDO SQLite para testes, mbstring, XML/DOM, ctype, curl, fileinfo, intl, openssl, tokenizer e zip; Composer 2; MySQL 8. Node 20.19+ somente se recompilar assets.

1. Crie banco `loja` UTF8MB4 e um usuário MySQL restrito a esse banco, com permissão para migrations. Não use root na aplicação.
2. Copie `.env.example` para `.env`. Defina `DB_HOST=127.0.0.1`, credenciais MySQL e `APP_URL=http://localhost:8000`.
3. Execute:

```bash
composer install
php scripts/ensure-key.php
php artisan migrate --seed
php artisan admin:authorize seu-email@gmail.com
php artisan serve
```

Acesse http://localhost:8000. Ajuste também `GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback`. `artisan serve` é apenas para desenvolvimento. Para build de assets: `npm ci && npm run build`; para trabalhar no CSS/JS: `npm run dev` em um terminal separado. Nenhum processo Node é necessário em produção.

## Google OAuth e administradores

Crie um projeto no Google Cloud, configure Google Auth Platform / tela de consentimento e um cliente OAuth **Web**. Escopos: `openid`, `email`, `profile`. Cadastre a URI de redirecionamento exata de cada ambiente, incluindo porta e HTTPS:

- Local Docker: `http://localhost:8089/auth/google/callback`
- VPS: `https://seu-dominio/auth/google/callback`

Preencha `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` e `GOOGLE_REDIRECT_URI` no `.env`. No modo de teste do Google, inclua seu e-mail entre os usuários de teste.

```bash
php artisan admin:authorize seu-email@gmail.com
# ou configure ADMIN_EMAIL no .env e rode:
php artisan admin:authorize
# revogar (passa a bloquear inclusive sessões existentes):
php artisan admin:authorize seu-email@gmail.com --revoke
```

`ADMIN_EMAIL` sozinho NÃO cria usuário: o comando é obrigatório. Somente e-mail verificado, previamente autorizado e ativo entra. Não há senha, cadastro público ou login de desenvolvimento. Google ID é vinculado na primeira autenticação e verificado nas próximas. Socialite valida state; callback não usa `stateless()`. Não há integração Calendar nem solicitação de acesso offline.

Após mudar `.env` com configuração cacheada: `php artisan config:cache`. Login real requer suas credenciais; os testes usam o provider Google simulado e cobrem autorização, e-mail verificado, troca de identidade e erro de state.

## Operação da loja

- Configure nome, contatos, WhatsApp (país + DDD, apenas números), adicional de personalização e informações de entrega.
- Cadastre/edite tipos e preço padrão. No produto, preço específico tem prioridade; em branco utiliza o padrão do tipo.
- Importe Yupoo, revise nome, slug, tipo, categoria, clube, temporada, público, tamanhos e preço. Marque ativo/publicado; destaque controla a home.
- Também é possível criar produto manual e informar URLs HTTPS de imagens. URLs comerciais substituem a galeria de origem. Nenhuma imagem do Yupoo é baixada.
- O cliente escolhe tamanho, nome e/ou número opcional, quantidade de 1 a 99 por linha e até 30 linhas. Não há compra mínima maior que 1.
- Personalização é um único acréscimo por unidade, seja nome, número ou ambos. O valor aparece no produto, carrinho e total de checkout.
- Carrinho é mantido na sessão por 120 minutos de inatividade; quantidades são editáveis. Para alterar tamanho/personalização, remova e adicione novamente.
- Checkout valida CPF, CEP, celular brasileiro, UF e e-mail. Preço é calculado no servidor; mudanças posteriores à revisão impedem confirmação silenciosa. Pedidos/itens/histórico são criados em transação; nonce único impede duplicação.
- Frete e prazo são combinados antes do pagamento e não compõem o total dos produtos. Não há pagamento eletrônico nem envio automático de mensagens/e-mails.
- A confirmação fornece o link de acompanhamento. Peça ao cliente para guardá-lo; não há recuperação pública por CPF ou e-mail nesta versão. O banco armazena apenas o hash do token, por isso o administrador não reconstrói o link.
- Admin consulta dados privados, abre WhatsApp, altera status e registra observações internas. O público vê etapas e itens, mas não observações internas, destinatário, telefone, e-mail, endereço ou CPF.

## Yupoo

Provider e parser em `app/Catalog`, orquestração em `app/Services/SyncCatalog.php`. Padrão: `https://lagnzi.x.yupoo.com/albums?tab=gallery`. A URL pode ser editada nas configurações; somente HTTPS em `*.x.yupoo.com/albums` é aceito. Redirect HTTP não é seguido. Timeout, limite de páginas, lote de detalhes e pausa entre requisições são configuráveis.

```bash
php artisan yupoo:sync
```

Sincronização web em Admin → Yupoo → Sincronizar agora. CLI é recomendado para catálogo grande. O painel limita a cinco álbuns e aproximadamente 20 segundos por execução; a CLI tem orçamento de 600 segundos. `YUPOO_MAX_PAGES=10`, `YUPOO_MAX_ALBUMS=50`, `YUPOO_DELAY_MS=500` são padrões. Cada execução processa um lote dos álbuns menos recentemente tentados; inclusive falhas avançam a fila. A ordem de tentativas fica no cache por 30 dias. Repita para progredir. Lotes truncados por quantidade ou duração são registrados como `partial`, com retorno CLI 1; apenas processamento integral sem erros retorna 0. O painel informa encontrados, novos, atualizados, sem alterações, ausentes e erros. Encontrados corresponde à listagem completa; demais contadores ao lote processado.

Uma listagem bloqueada/vazia ou com paginação incompleta falha sem marcar ausência. Uma listagem completa válida pode marcar fontes ausentes, sem excluir nem despublicar produtos. As decisões comerciais continuam manuais. Falhas nos detalhes preservam o produto anterior. Importação não altera nomes, preço ou publicação comercial já revisados.

**Limitação observada em 08/10/2026:** o fornecedor retornou HTTP 567 neste ambiente, sem catálogo utilizável. O parser foi validado com fixtures simuladas; não houve importação real bem-sucedida. Nenhum bypass foi implementado. Mudanças de HTML/paginação exigem ajustar apenas o adapter e suas fixtures. Hotlink de imagens pode falhar por bloqueio do fornecedor; há fallback visual. Uma futura coleta externa pode implementar a mesma interface `CatalogProvider`.

## Testes e qualidade

```bash
php artisan test
composer validate --strict
vendor/bin/pint --test
npm run build
php artisan route:list
php artisan view:cache
```

Por padrão, PHPUnit usa SQLite em memória. Para MySQL real no PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/test-mysql.ps1
```

O script inicia o serviço `mysql-test` (perfil `testing`), banco/usuário `loja_test`, sem porta publicada e com dados temporários em tmpfs. Esse usuário não acessa o MySQL operacional. A suíte recria tabelas somente nesse serviço. A proteção em `scripts/test-bootstrap.php` rejeita outros alvos e configuração cacheada. O serviço de teste é removido ao terminar. Não execute PHPUnit em paralelo com a homologação de navegador que usa o mesmo banco de teste.

Alternativa Bash, depois de iniciar o app:

```bash
docker compose --profile testing up -d --wait mysql-test
docker compose exec -T -u www-data -e APP_CONFIG_CACHE=/tmp/loja-test-config.php -e DB_CONNECTION=mysql -e DB_HOST=mysql-test -e DB_DATABASE=loja_test -e DB_USERNAME=loja_test -e DB_PASSWORD=isolated-test-only app php artisan test
# Depois dos testes, preservando o exit code da suíte:
docker compose --profile testing rm --stop --force mysql-test
```

**Testes locais e clones novos:** `/tests/` está no `.gitignore` por solicitação do proprietário. Os testes e fixtures continuam no ambiente local, mas não estarão em um clone novo. Não há CI configurado. `composer test` e PHPUnit dependem dessa pasta: restaure a suíte de uma cópia local/artefato privado antes de executá-los. O script MySQL falha explicitamente se ela não existir; ausência de testes não equivale a aprovação. `composer install --no-dev` e o deploy não dependem de `tests/`.

Detalhes dos testes executados e limites deste ambiente em `docs/VALIDATION.md`.

## Deploy na VPS — sem Docker

1. Instale PHP 8.3-FPM/extensões e Composer. Use um diretório independente, por exemplo `/var/www/loja`. Não altere outros virtual hosts ou bancos.
2. Extraia o código, preserve `.env`, dados e `APP_KEY` existentes em atualizações. Configure MySQL, Google OAuth e domínio.
3. Defina `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://seu-dominio`, `SESSION_SECURE_COOKIE=true`, `DB_HOST=127.0.0.1` e senhas fortes. Gere APP_KEY apenas na primeira instalação. Guarde backup dessa chave; ela é necessária para descriptografar CPF.
4. Instale dependências e atualize schema:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
# Primeira instalação somente:
php scripts/ensure-key.php
php artisan migrate --force
php artisan db:seed --force
php artisan admin:authorize seu-email@gmail.com
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

5. Os assets em `public/build` já estão compilados. Se alterar frontend, compile localmente (`npm ci && npm run build`) e envie o build, incluindo manifest. Não precisa Node na VPS.
6. Garanta escrita de PHP-FPM em **somente** `storage` e `bootstrap/cache`: ajuste dono/grupo ao usuário de deploy e grupo do pool (geralmente www-data), `chmod -R ug+rwX storage bootstrap/cache`. Evite `chmod 777`. Demais arquivos somente leitura para FPM; `.env` restrito ao usuário/grupo do processo.
7. Crie o virtual host a partir de `docs/nginx-example.conf`. Ajuste domínio, certificados e socket PHP. Nginx aponta exclusivamente para `/var/www/loja/public`. Valide `sudo nginx -t` antes de `sudo systemctl reload nginx`.
8. Habilite OPcache; para VPS pequena, considere pool FPM próprio com `pm=ondemand`, `pm.max_children=3`, `pm.process_idle_timeout=10s`. Dimensione conforme RAM e outros sistemas. Não altere pools existentes sem avaliar seus recursos.
9. Faça backup de MySQL, `.env`/APP_KEY e configurações antes de migrations. Preserve arquivos de sessão se quiser manter carrinhos entre releases. Reinicie/recarregue apenas o pool/serviço necessário após atualização do código.

Não há upload local nesta versão; `storage:link` só será necessário quando houver assets públicos próprios. Não exponha `storage/app/private`. Nenhum worker permanente é necessário. O app usa cache e sessões em arquivo, adequado a uma única VPS. Múltiplas instâncias exigirão storage de sessão/lock compartilhado.

## Cron

Opção simples, uma vez ao dia (ajuste horário e usuário do PHP-FPM):

```cron
0 3 * * * cd /var/www/loja && /usr/bin/php artisan yupoo:sync >> /var/www/loja/storage/logs/yupoo-cron.log 2>&1
```

Alternativa: `YUPOO_SCHEDULE_ENABLED=true`, `php artisan config:cache`, e:

```cron
* * * * * cd /var/www/loja && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

Escolha somente uma estratégia. Locks evitam concorrência; rotação de logs deve incluir o arquivo de cron, se usado. Não configure frequência agressiva; respeite disponibilidade/permissões do fornecedor.

## Segurança e privacidade

CSRF nativo, escaping Blade, validação no servidor, queries parametrizadas, allowlist de cadastros/configurações, middleware administrativo, policy de pedidos, rate limits, cookie HttpOnly/SameSite=Lax e criptografia do CPF. Nenhum secret é editável no painel. Produção requer HTTPS e cookie Secure.

Os logs da integração não registram HTML, tokens ou dados pessoais. Os exemplos Nginx desligam access log nas URLs com token e no callback OAuth. Se usar proxy/CDN adicional, faça configuração equivalente. Não registre bodies de checkout. Os dados privados não são enviados ao acompanhamento; token permanece uma credencial de acesso aos itens do pedido. Backups também contêm dados pessoais e devem ter acesso restrito.

No Docker, execute Artisan com `docker compose exec -u www-data app php artisan ...`, principalmente testes, sincronização e caches. Composer continua separado (`docker compose exec app composer ...`). Se comandos antigos executados como root deixarem logs/views/cache sem escrita para PHP-FPM, rode `docker compose exec app sh scripts/fix-permissions.sh`: somente `storage` e `bootstrap/cache` recebem dono/grupo `www-data`, diretórios 2770 e arquivos 0660. Sem Docker, adapte usuário/grupo ao pool FPM e execute comandos de runtime com esse usuário; nunca altere a propriedade de toda a aplicação para o processo web.

**Antes de abrir vendas:** revise os textos provisórios em `resources/views/store/legal.blade.php`, identifique o responsável, defina retenção/atendimento e confirme condições comerciais, frete e prazos. A aplicação não executa cálculo tributário oficial. Custos e impostos são anotações administrativas configuráveis, sem conversão cambial automática.

## Estrutura

- `app/Models`: entidades e relacionamentos.
- `app/Services`: carrinho, checkout, histórico e sincronização.
- `app/Catalog`: contrato, HTTP e parser Yupoo.
- `app/Http`: controllers pequenos, Form Requests e middleware.
- `app/Rules`, `app/Support`, `app/Policies`: CPF, dinheiro e autorização.
- `database`: migration normalizada e seeders separados.
- `resources/views`: loja, painel e componentes Blade.
- `resources/css`, `resources/js`: Bootstrap, tokens visuais e JS pequeno.
- `routes`: HTTP e comandos Artisan / Scheduler.
- `tests`: regras, fluxos HTTP, auth simulada e fixtures offline.
- `docker`, `compose.yaml`, `docs`: desenvolvimento e implantação.

`ARCHITECTURE.md` detalha limites, fluxo de publicação e decisões. Laravel Socialite evita implementar OAuth manualmente; Symfony DomCrawler/CssSelector isola parsing HTML. Pint, PHPUnit, Mockery e Collision são ferramentas somente de desenvolvimento. Não há Redis, Elasticsearch, filas externas ou microserviços.

## Próximas evoluções

- Estoque por variante: quantidade, reservas, disponível, mínimo e pronta entrega coexistindo com encomendas.
- Lotes administrativos relacionando itens de vários pedidos a compras do fornecedor, custos/frete/imposto estimado/margem.
- Mensagem ao fornecedor gerada a partir dos itens de um lote.
- Login de clientes por Google, com associação verificada de pedidos anteriores e separação de permissões.
- `PaymentGateway` como contrato de integração futura; confirmação idempotente separada da criação do pedido.
- Recuperação segura do link de acompanhamento, política de retenção automatizada e notificações por e-mail/WhatsApp mediante integração própria.
- Catálogo externo confiável e imagens em object storage, caso a operação evolua.

Esses módulos não fazem parte desta entrega.

## Referências técnicas

- https://laravel.com/docs/12.x/deployment
- https://laravel.com/docs/12.x/socialite
- https://developers.google.com/identity/protocols/oauth2/web-server
- https://getbootstrap.com/docs/5.3/
