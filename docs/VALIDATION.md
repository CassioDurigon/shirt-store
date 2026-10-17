# Validação local — 16/10/2026

Revisão para produção em Windows, Docker, PHP 8.3, MySQL 8 e navegadores automatizados. Sem deploy. Testes com escrita usaram banco isolado `mysql-test/loja_test` ou SQLite em memória; nenhum pedido de teste foi criado na loja.

Revisão adicional Ubuntu 26.04.1 / PHP 8.5 / MySQL 8.4: [COMPATIBILITY.md](COMPATIBILITY.md).

## Correções

- Favicons preenchidos de Font Awesome Free Solid, gerados por `npm run icons`; sem desenhos manuais ou CDN. Licença em `docs/licenses/font-awesome.txt`.
- Contraste dos botões secundários e dos textos com cores primárias claras. O favicon mantém a cor selecionada; textos recebem um tom legível.
- Carrinho e acompanhamento: textos longos não empurram preços para fora da tela mobile, inclusive em WebKit.
- Configurações com entradas inválidas em formato de array voltam ao formulário sem erro 500.
- Limite de downloads do fornecedor durante a transferência, não apenas após carregar o corpo. Redirecionamentos e descompressão automática desativados; limites de 5 MB para páginas e 15 MB para imagens.
- Logs da importação deixam de incluir mensagens brutas de exceções, que poderiam conter detalhes do banco.
- Filtro de preço com conversão numérica explícita, compatível com MySQL e SQLite.
- Texto da privacidade alinhado ao checkout atual: nome e WhatsApp. Textos comerciais/legais continuam provisórios até revisão do responsável.
- README e guia de produção simplificados; removidas instruções antigas sobre endereço, status, publicação e ausência de worker.

## Resultados

- SQLite: **78 testes / 475 asserções**, aprovados.
- MySQL: **78 testes / 475 asserções**, aprovados na execução final (103,92 s).
- Importação simulada de **10.000 produtos**, fila real no banco de teste, progresso e preservação de cadastros existentes.
- Navegador: compra completa, personalização, alteração/remoção de itens, acompanhamento, status, sessão após reiniciar PHP-FPM, CSRF, acesso administrativo e ausência de tokens privados nos access logs.
- Mobile do cliente: **50 verificações**, sem falhas; Chromium em **320/360/390/430 px** e WebKit em **390 px**, com toque e nomes/personalizações longos. Filtros, abas, galeria, carrinho, checkout e acompanhamento exercitados.
- Acessibilidade automática: 22 combinações de página/largura, mais cores verde, vermelha e amarela; **zero violações WCAG A/AA detectadas** após correções. Carrinho, checkout e acompanhamento também verificados no fluxo mobile.
- JavaScript: nenhum erro não tratado nos fluxos exercitados. Sintaxe PHP: **81 arquivos** aprovados. Pint, Composer validate/platform requirements, `npm ci` e build: aprovados.
- `composer audit` e `npm audit`: **zero vulnerabilidades conhecidas reportadas** na execução.
- HTTP: `.env`/`.git` bloqueados; arquivos privados fora da raiz pública; admin sem sessão redireciona; proxy sem assinatura retorna 403; token inválido retorna 404. Testes cobrem XSS por configuração, validação, autorização Google simulada, preços no servidor e duplicação de pedido.
- Downloads reais contra o servidor de teste: corpos acima do limite interrompidos, com e sem tamanho anunciado.
- Configuração de produção em ambiente isolado: caches de configuração/rotas/views, debug desligado e cookie de sessão Secure/HttpOnly aprovados. `nginx -t` aprovado no ambiente Docker.
- Carga leve local: 20 leituras do catálogo, concorrência 4, todas HTTP 200; mediana **2,32 s**, máximo **2,78 s**. Não representa capacidade da VPS.
- Backup `backups/loja-20261016-114824.sql`: SHA-256 conferido e restauração isolada aprovada; 9.194 produtos, 4 publicados, 1 pedido, 1 status e nenhuma tarefa pendente no snapshot. Gere outro se alterar os dados antes da migração.

## Reproduzir

```powershell
powershell -ExecutionPolicy Bypass -File scripts/test-mysql.ps1
powershell -ExecutionPolicy Bypass -File .qa/run-browser.ps1
powershell -ExecutionPolicy Bypass -File .qa/run-mobile.ps1
```

Não execute simultaneamente scripts que usam `mysql-test`. `/tests/` e `.qa/` não são versionados por decisão anterior; cópia privada preservada em `backups/validation-suite-20261016.zip`. Para navegador, instale dependências em `.qa` e Chromium/WebKit pelo Playwright. Relatórios JSON e capturas ficam em `.qa`.

## Limites antes da produção

- Mobile foi emulado em navegadores desktop; não houve teste em aparelhos físicos.
- Google OAuth foi simulado nos testes. Confirmar login real, DNS, certificado, renovação TLS e firewall na VPS.
- Integração Yupoo validada com fixtures, mocks e fila; disponibilidade e conteúdo atual do fornecedor não foram auditados nesta rodada.
- Não foi executado pentest externo completo nem ensaio de capacidade da VPS. Ausência de alertas automatizados não garante ausência de vulnerabilidades.
- Completar identidade/contatos, termos, privacidade e condições comerciais antes de abrir vendas. Conferir produtos publicados e preservar APP_KEY ao migrar.
