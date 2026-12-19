# Compatibilidade

Ambiente validado em 16/10/2026: Ubuntu 26.04.1 LTS, PHP 8.5.4, MySQL 8.4.11, Composer 2.9.5 e Nginx 1.28.3. Nenhuma atualização de dependências PHP foi necessária.

## Resultados

| Verificação | Resultado |
| --- | --- |
| Instalação das dependências (com e sem dev) | Passou; nenhum bloqueio ao PHP 8.5 |
| Composer validate, requisitos de plataforma e audit | Passou; nenhum aviso de vulnerabilidade conhecido |
| PHPUnit + MySQL 8.4 | 81 testes, 509 asserções; passou |
| PHPUnit + SQLite em memória | 81 testes, 509 asserções; passou |
| Sintaxe da aplicação e dependências | Passou sem avisos |
| Pint | Passou |
| Assets Vite e npm audit | Build passou; zero vulnerabilidades reportadas |
| Migrations, seed, consultas, transações e worker database | Passou com MySQL estrito e `caching_sha2_password` |
| OAuth (Google Socialite) | Regras de autorização, state e rejeição de state inválido testados |
| Importação Yupoo | Parser, paginação, repetição, falhas e limites testados |
| Mobile cliente | Verificações Chromium/WebKit, 320–430 px, sem falhas |
| Produção sem dev | Caches de configuração/rotas/views e permissões passaram |
| Nginx + FPM com HTTPS local | Sessão Secure/HttpOnly, CSRF e bloqueio de arquivos privados passaram |

## Notas

- OPcache é integrado ao PHP 8.5; não é necessário instalar módulo separado.
- MySQL 8.4 usa autenticação atual (`caching_sha2_password`); a autenticação antiga foi desativada.
- Testes não garantem disponibilidade futura de serviços externos (Google, Yupoo).

## Fontes oficiais

- [Laravel 12: suporte a PHP 8.2–8.5](https://laravel.com/framework/docs/12.x/releases) e [deploy](https://laravel.com/docs/12.x/deployment).
- [PHP 8.5: mudanças/OPcache](https://www.php.net/manual/en/migration85.incompatible.php).
- [MySQL 8.4: autenticação antiga desativada](https://dev.mysql.com/doc/refman/8.4/en/native-pluggable-authentication.html).
- [Google OAuth para aplicações web](https://developers.google.com/identity/protocols/oauth2/web-server).
