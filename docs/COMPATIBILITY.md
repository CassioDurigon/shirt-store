# Compatibilidade de produção — 16/10/2026

Compatível nos cenários executados com Ubuntu 26.04.1 LTS, PHP 8.5.4 e MySQL 8.4.11. Nenhuma atualização de dependências PHP foi necessária: `composer.json` e `composer.lock` preservados. Nenhum deploy ou acesso à VPS; banco local operacional preservado.

## Ambiente e resultados

Projeto Docker exclusivo `loja-compat85`, fonte copiada sem `.env`, vendor e storage independentes, banco em tmpfs, chave fictícia. Ubuntu oficial 26.04.1 amd64; PHP 8.5.4-0ubuntu1.3, Composer 2.9.5 e Nginx 1.28.3 dos repositórios oficiais. Servidor MySQL da imagem oficial `mysql:8.4` (8.4.11); cliente MySQL do Ubuntu.

| Verificação | Resultado |
| --- | --- |
| 113 pacotes do lockfile, instalação dev e 81 pacotes sem dev | Passou; nenhum bloqueio ao PHP 8.5 |
| Composer validate estrito, requisitos de plataforma e audit | Passou; nenhum aviso de vulnerabilidade conhecido |
| PHPUnit + MySQL 8.4 | 81 testes, 509 asserções; passou |
| PHPUnit + SQLite em memória | 81 testes, 509 asserções; passou |
| E_ALL, falha em warning/deprecation/notice | Nenhum problema reportado na execução final |
| Sintaxe da aplicação e dependências | 81 arquivos próprios e 7.497 de vendor; passou sem avisos |
| Pint | 79 arquivos; passou |
| Assets Vite e npm audit (incluindo dev) | Build passou; zero vulnerabilidades reportadas |
| Migrations, seed, consultas, transações e worker database | Passou com MySQL estrito e `caching_sha2_password` |
| Backup MySQL 8.0 restaurado em banco separado 8.4 | 9.194 produtos, 4 publicados, 1 pedido e 13 configurações; tabelas verificadas OK |
| OAuth | Regras de autorização testadas; provider real Socialite com transporte Google simulado, state e rejeição de state inválido |
| Yupoo | Parser, paginação, repetição, falhas, limites e lote simulado de 10 mil produtos passaram; leitura HTTPS real HTTP 200 |
| cURL/TLS | Google e Yupoo HTTP 200 com certificado verificado; limite real de download testado |
| Mobile cliente | 50 verificações Chromium/WebKit, 320–430 px, sem falhas; carrinho, checkout, acompanhamento e acessibilidade |
| Produção sem dev | Caches de configuração/rotas/views, permissões www-data e cache persistente passaram |
| Nginx + FPM com HTTPS local | Configuração final, certificado de teste, páginas, sessão Secure/HttpOnly, CSRF 419 e bloqueio de arquivos privados passaram |
| Serviço systemd | Sintaxe validada com systemd-analyze; execução do worker coberta pela suíte |

A primeira execução PHPUnit usou cache em arquivos herdado do container e acumulou throttling (HTTP 429). A configuração da execução foi corrigida para `CACHE_STORE=array` e `SESSION_DRIVER=array`; não houve alteração dos limites da aplicação. Evidências privadas e configuração temporária estão em `.qa/compat85/` (ignorado pelo Git).

## Correções de implantação

- Roteiro e sockets ajustados de PHP 8.3 para 8.5; worker usa `/usr/bin/php8.5`.
- OPcache integrado ao PHP 8.5: removida instrução de instalar módulo separado.
- Novos exemplos de PHP e pool FPM; permissões preservam executáveis do Composer e limitam escrita do usuário web.
- MySQL usa autenticação atual; restauração não inclui bancos de sistema. APP_KEY existente e orientações de backup preservadas.
- Sem PPA ou mistura de distribuições; disponibilidade confirmada por `apt-cache policy` no Ubuntu alvo.

## Conferir na VPS

Não foram reproduzidos kernel/boot da VPS, systemd como PID 1, firewall Oracle, DNS, certificado público/renovação, limites reais de RAM/disco ou arquitetura ARM64. O servidor MySQL testado usa a distribuição da imagem oficial, não o pacote servidor do Ubuntu (cuja disponibilidade 8.4.11 foi confirmada). Validar instalação e serviço desse pacote na VPS.

Concluir login Google real com URI HTTPS e conta autorizada; fazer uma importação pequena a partir do IP da VPS e um pedido controlado. Testes não garantem disponibilidade futura do Yupoo nem ausência absoluta de vulnerabilidades. A migration de ordenação foi aplicada, revertida e reaplicada no backup restaurado. Esse backup já tinha as demais migrations aplicadas; não foi validado upgrade físico do diretório de dados, somente restauração SQL. Não foi usada a APP_KEY real para abrir campos antigos criptografados no ambiente de teste.

## Ordenação dos tipos

Campo **Ordem** em Admin → Tipos; menores números primeiro, empate por nome/ID. Home, catálogo e seleção de tipo no produto usam a mesma ordenação. A migration preserva a ordem alfabética inicial; não muda publicações, preços ou pedidos. Três testes novos cobrem persistência, tipos inativos, validação, autorização e empates; passaram também no PHP 8.3 local. Navegador confirmou salvamento pelo painel, ordem igual na home/catálogo e layout de 320 px. Backup local gerado antes da migration: `backups/loja-20261016-222228.sql`.

## Arquivos desta revisão

- Deploy/documentação: `README.md`, `producao.md`, `docs/COMPATIBILITY.md`, `docs/VALIDATION.md`, `docs/nginx-example.conf`, `docs/nginx-http-example.conf`, `docs/loja-import.service`, `docs/php85-production.ini`, `docs/php85-fpm-pool.conf`.
- Ordenação: `app/Models/ProductType.php`, `app/Http/Controllers/StoreController.php`, `app/Http/Controllers/Admin/RegistryController.php`, `app/Http/Controllers/Admin/ProductController.php`, `resources/views/admin/registry.blade.php`, `database/migrations/2026_10_16_000002_add_sort_order_to_product_types.php`.
- Testes privados: `tests/Feature/ProductTypeOrderTest.php` e `.qa/compat85/`. As outras alterações já existentes no Git foram preservadas. Compose/Dockerfile principais e lockfile PHP não foram modificados nesta revisão.

## Fontes oficiais

- [Laravel 12: suporte a PHP 8.2–8.5](https://laravel.com/framework/docs/12.x/releases) e [deploy](https://laravel.com/docs/12.x/deployment).
- [PHP 8.4: mudanças](https://www.php.net/manual/en/migration84.incompatible.php) e [depreciações](https://www.php.net/manual/en/migration84.deprecated.php); [PHP 8.5: mudanças/OPcache](https://www.php.net/manual/en/migration85.incompatible.php) e [depreciações](https://www.php.net/manual/en/migration85.deprecated.php).
- [Ubuntu PHP](https://packages.ubuntu.com/resolute/php/) e [MySQL](https://packages.ubuntu.com/resolute/mysql-server).
- [MySQL 8.4: chaves estrangeiras](https://dev.mysql.com/doc/refman/8.4/en/create-table-foreign-keys.html) e [autenticação antiga desativada](https://dev.mysql.com/doc/refman/8.4/en/native-pluggable-authentication.html).
- [Google OAuth para aplicações web](https://developers.google.com/identity/protocols/oauth2/web-server).
