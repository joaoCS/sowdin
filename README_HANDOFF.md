# Sowdin — versão com integração de Market Data

Projeto Laravel existente com módulo adicional de cotações e gráficos de mercado.

## Instalação
1. Configure `.env` a partir de `.env.example` e defina `BRAPI_TOKEN`.
2. Execute `composer install` e `npm install`.
3. Execute `php artisan key:generate` se for uma instalação nova.
4. Execute `php artisan migrate`.
5. Configure o cron do Laravel Scheduler conforme `docs/IMPLEMENTACAO_MARKET_DATA.md`.

## Market Data
Acesse `/app/investments/market` após autenticar. A integração usa a API v2 da brapi.dev e exibe dados com atraso conforme o plano e licenciamento contratado. Consulte `docs/IMPLEMENTACAO_MARKET_DATA.md` antes de publicar.

## Segurança
O pacote não inclui `.env`, `vendor`, `node_modules`, `.git` ou banco SQLite local. Nunca versionar tokens, senhas ou dados pessoais.
