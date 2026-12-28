
# Sowdin

### Plataforma Inteligente de Gestão Financeira

O Sowdin é uma aplicação financeira desenvolvida em Laravel, com recursos para controle financeiro pessoal, gestão patrimonial e acompanhamento de investimentos.

## Funcionalidades

- Dashboard financeiro.
- Gestão de receitas.
- Gestão de despesas.
- Despesas recorrentes.
- Gestão de cartões e faturas.
- Categorias financeiras.
- Gestão de investimentos.
- Cotações e gráficos de mercado.
- Reserva de emergência.
- Metas financeiras.

## Tecnologias

- PHP 8.4+
- Laravel 12
- MySQL
- JavaScript
- Alpine.js
- Tailwind CSS
- Vite
- API BRAPI para dados de mercado.

## Instalação

Clone o repositório:

```bash
git clone https://github.com/MatewsCosta/Sowdin.git
cd Sowdin
```

Instale as dependências:

```bash
composer install
npm install
```

Configure o ambiente:

```bash
copy .env.example .env
php artisan key:generate
```

Configure no `.env`:

```env
APP_NAME=Sowdin
BRAPI_TOKEN=
```

Configure também as credenciais do banco de dados.

Execute as migrations:

```bash
php artisan migrate
```

Compile os arquivos:

```bash
npm run build
```

Inicie o servidor:

```bash
php artisan serve
```

## Market Data

O módulo de mercado disponibiliza:

- Consulta de cotações.
- Histórico de preços.
- Gráficos de evolução.
- Atualização programada de dados.

Acesse:

`/app/investments/market`

A integração utiliza a API BRAPI. Consulte a documentação técnica:

`docs/IMPLEMENTACAO_MARKET_DATA.md`

## Segurança

- Nunca versionar arquivos `.env`.
- Nunca publicar tokens ou senhas.
- Não armazenar credenciais em arquivos de documentação.
- Proteger dados financeiros dos usuários.

## Versionamento

Projeto mantido no GitHub:

https://github.com/MatewsCosta/Sowdin
