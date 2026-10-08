# Validação local — 08/10/2026

Ambiente: Windows/PowerShell/VSCode, Docker Desktop 4.87, Compose, PHP 8.3.35, Laravel 12.69.3, MySQL 8.0, Nginx/PHP-FPM, Node 24.14.1. Este relatório substitui as limitações da entrega anterior: Docker e MySQL real foram efetivamente executados.

## Revisão e correções

Foram lidos README, arquitetura, validação anterior e todos os arquivos próprios de aplicação, migrations, seeders, configurações, rotas, comandos, scripts, requests, middleware, policy, modelos, serviços, parser, views, CSS/JS, manifests e testes. Não havia AGENTS.md aplicável nem CI. Alterações locais existentes foram preservadas; não houve commit, push ou deploy.

- Porta alinhada em Compose, `.env`, exemplo e documentação: **8089**.
- Dependências PHP movidas para volume Linux `vendor_data`; código permanece no workspace Windows. Healthcheck de PHP-FPM e resolução dinâmica do serviço no Nginx.
- Serviço MySQL exclusivo de testes, sem porta publicada, usuário restrito e dados temporários. Bootstrap da suíte recusa banco operacional e configuração cacheada. O script remove o container de teste mesmo quando falha.
- `/tests/` e artefatos locais ignorados, sem apagar testes. Nenhum teste estava rastreado; portanto não foi necessário executar `git rm --cached`. `.env.example`, lockfiles, placeholders e `public/build` continuam elegíveis para versionamento.
- Setup PowerShell/shell preserva APP_KEY existente. A instalação encontrada tinha chave vazia; foi gerada uma vez. Nova execução confirmou `.env` idêntico por SHA-256, sem exibir a chave.
- Permissões de runtime corrigidas para PHP-FPM. Diretórios usam setgid; Artisan de runtime e testes roda como `www-data`. Isso evita arquivos criados por root bloqueando escrita de logs, views e cache.
- Entradas malformadas de catálogo/checkout recebem validação; CPF não converte arrays em strings. IDs comerciais exigem inteiros; IDs de cadastros inválidos retornam 404. Produto removido logicamente não provoca erro ao adicionar ao carrinho. Checkout indisponível retorna ao carrinho para revisão.
- Publicação rejeita tamanhos inativos/duplicados e URLs comerciais acima de 2048 bytes. Configurações são gravadas em transação; seleção do status inicial relê dados sob lock.
- Vinculação Google exige subject/e-mail presentes e usa transação/lock. Não foi criado bypass administrativo.
- DemoSeeder preserva preços comerciais e produtos já existentes/excluídos; preço demonstrativo fica no produto, não no tipo compartilhado.
- Yupoo rejeita paginação repetida/incompleta, reinicia o orçamento temporal, conta a pausa no timeout e avança a fila mesmo após falhas. Lotes incompletos são `partial`; lock é liberado inclusive se a criação do log falhar. Dados e imagens comerciais anteriores são preservados em falhas de detalhes.
- Nginx exclui tokens/callbacks dos access logs usando a URI original, inclusive após redirect interno. JS trata imagens já quebradas antes do carregamento do módulo e restaura o botão ao voltar pelo histórico.

Remoção comprovada: `fakerphp/faker` e sua configuração de locale, pois não existem factories nem usos dessa biblioteca nos fontes/testes próprios. `composer.lock` atualizado e suítes repetidas após remoção. Nenhum arquivo próprio de funcionalidade foi removido. O build substituiu os assets com hash anteriores pelos atuais; licenças Bootstrap foram preservadas.

## Execuções e resultados

- `docker compose build`: aprovado; PHP-FPM, Nginx e MySQL iniciados de fato.
- `composer install`, `composer validate --strict`, `composer check-platform-reqs`: aprovados. Composer audit e npm audit: nenhuma vulnerabilidade conhecida reportada.
- Migration original e DatabaseSeeder aprovados em MySQL operacional novo. DemoSeeder executado somente no banco de teste.
- PHPUnit/MySQL final: **45 testes aprovados, 209 asserções, 18,12 segundos**. Toda execução destrutiva usou `mysql-test/loja_test`, nunca `mysql/loja`. Container de teste removido automaticamente ao terminar.
- SQLite: suíte completa de 43 testes/197 asserções aprovada após remoção do Faker; os dois casos adicionais de Yupoo foram validados junto com todo SyncTest: 10 testes/30 asserções.
- Pint: 67 arquivos aprovados. `route:list`, `route:cache`, `view:cache`, `config:cache` e `nginx -t`: aprovados; home HTTP 200 com configuração cacheada. Configuração foi descacheada novamente para facilitar edição local do `.env`.
- `npm ci` e `npm run build`: aprovados; manifest, CSS/JS e fontes em `public/build`.
- Tentativa controlada de PHPUnit apontando `DB_DATABASE=loja` foi recusada no bootstrap antes de migrations.
- Contagens operacionais antes/depois do reinício e dos testes: 0 produtos, 0 pedidos, 0 usuários, 9 configurações, 14 tamanhos, 12 status, 1 log da tentativa Yupoo. Nenhum dado fictício de compra foi inserido no banco operacional.
- Cache em arquivo persistiu após reinício do PHP-FPM; MySQL preservou os dados no volume. Carrinho/sessão criptografada persistiu após reiniciar o container PHP-FPM de homologação, aguardando seu healthcheck.

## Navegador e HTTP reais

Chromium/Playwright contra Nginx + PHP-FPM + MySQL de teste, com `APP_ENV=local` e CSRF ativo. Nenhuma sessão administrativa artificial foi criada.

- Home, catálogo, produto, carrinho, login, termos e privacidade em **390 e 1440 px**; sem overflow horizontal nas páginas verificadas. Inspeção das capturas de home, checkout e acompanhamento.
- Fluxo completo: catálogo → produto → tamanho/nome/número/quantidade → carrinho → checkout → confirmação → acompanhamento. Pedido de duas peças totalizou R$ 299,80.
- Alteração de status pelo serviço de aplicação refletida no acompanhamento. As rotas administrativas de produtos/publicação/preços/tamanhos/configurações/pedidos/status foram exercitadas pela suíte HTTP com administrador autenticado em teste.
- Acompanhamento não expôs destinatário, CPF, e-mail, endereço nem observação interna; respondeu `Cache-Control: no-store` e `Referrer-Policy: no-referrer`.
- POST sem CSRF: **419**. Admin sem autenticação: **302 para login**; usuário inativo: **403** na suíte.
- Cookie de sessão: HttpOnly e SameSite=Lax. Secure fica desativado apenas para HTTP local.
- Nenhum erro JavaScript ou HTTP inesperado no fluxo final. URLs `/acompanhar/` e `/auth/` ausentes dos access logs verificados.
- Evidências atuais ficam em `.qa/` (ignorado pelo Git): scripts, `browser-result.json` e capturas. `docs/previews` contém imagens anteriores, não evidência desta execução.

Houve tentativas intermediárias malsucedidas: uso de opção Artisan inexistente, execução durante regeneração do autoload e falta de escrita em arquivos root. Foram corrigidas e os testes afetados repetidos. Logs históricos foram mantidos; não se afirma que nunca houve erros. Um primeiro teste de sessão reiniciou o FPM sem aguardar prontidão e recebeu 502; passou após adicionar/aguardar o healthcheck.

## Docker e tempo de resposta

Uso normal: **3 containers**, `nginx`, `app`, `mysql`. A porta pública é **http://localhost:8089**, painel **http://localhost:8089/admin**. MySQL e PHP-FPM não publicam portas no host. A porta 8090 foi usada somente na homologação temporária; containers `qa-app`, `qa-nginx` e `mysql-test` são removidos ao terminar.

Home antes da otimização: HTTP 200 em **5,994 s**, asset estático em 0,241 s. Após volume Linux para vendor: primeira resposta 0,868 s, seguintes **0,384 / 0,583 / 0,400 / 0,398 s**. Aproximadamente 10–15 vezes mais rápido nessas medições locais. O código e os dados permaneceram no lugar. Dependências instaladas no volume pelo lockfile; vendor do host preservado para o editor.

## Comandos reproduzíveis

PowerShell, na raiz do projeto:

```powershell
# Instalar/atualizar ambiente sem regenerar chave existente:
powershell -ExecutionPolicy Bypass -File scripts/setup-local.ps1
# Uso cotidiano:
docker compose up -d --wait
docker compose stop
# MySQL de teste criado e removido automaticamente:
powershell -ExecutionPolicy Bypass -File scripts/test-mysql.ps1
# SQLite em memória:
docker compose exec -u www-data app php artisan test
# Qualidade/assets:
docker compose exec app composer validate --strict
docker compose exec app vendor/bin/pint --test
npm ci
npm run build
# Logs e estado:
docker compose logs --tail 100 app nginx mysql
docker compose ps
```

Para remover containers preservando os volumes: `docker compose --profile testing down`, **sem `-v`**. Nunca use migrations destrutivas no banco operacional. Um clone novo não contém `tests/`; restaure a cópia privada antes da suíte. Não há CI; a ausência de testes é erro, não sucesso. Deploy Linux sem Docker continua documentado no README e em `docs/nginx-example.conf`; não foi realizado deploy em VPS.

## Pendências externas

- **Google real:** `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` e `ADMIN_EMAIL` estavam vazios. Falta criar/configurar cliente OAuth Web, consentimento/usuários de teste, callback **http://localhost:8089/auth/google/callback**, preencher as credenciais e autorizar o e-mail com `docker compose exec -u www-data app php artisan admin:authorize seu-email@gmail.com`. `ADMIN_EMAIL` é opcional quando o e-mail é passado ao comando. OAuth real não testado; mocks cobrem sucesso, desconhecido, não verificado, subject diferente/vazio e state inválido.
- **Yupoo real:** consulta ao fornecedor retornou **HTTP 567**, 7351 bytes, sem catálogo utilizável. `yupoo:sync` retornou `failed`, found=0, missing=0, errors=1. Não houve importação real bem-sucedida, nem bypass. Parser/limites/locks/paginação/falhas foram validados com fixtures; compatibilidade com o HTML real depende de acesso autorizado.
- **Conteúdo comercial:** identidade, contatos, preços, frete/prazos e textos legais continuam sujeitos à revisão do proprietário antes de vendas. Nenhuma funcionalidade comercial extra foi adicionada.
