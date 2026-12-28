# Sowdin Invest — Cotações e gráficos de mercado

## Escopo desta entrega

- Integração inicial com brapi.dev usando a API v2.
- Cotações com atraso conforme o plano do fornecedor.
- Ativos pesquisáveis por ticker: ações, FIIs, ETFs, BDRs e índices cobertos pela API.
- Histórico OHLCV diário/semanal/mensal persistido no banco.
- Gráfico de linha (usa `adjustedClose` quando disponível), candlestick e volume com Lightweight Charts 5.
- Rotas protegidas por autenticação e chave da API mantida no servidor.
- Comando agendado para atualização de cotações a cada 30 minutos e histórico diário.

> A cobertura efetiva de cada ticker, granularidade, atraso, limites e direitos de exibição dependem do plano e contrato da brapi. Esta implementação não habilita dados em tempo real nem concede licença de redistribuição por si só.

## Instalação

1. Copie os arquivos do pacote para a raiz do projeto Laravel, preservando os diretórios.
2. Configure no `.env`:

```dotenv
BRAPI_TOKEN=COLOQUE_SUA_CHAVE_AQUI
```

3. Execute:

```bash
php artisan config:clear
php artisan migrate
php artisan route:list --path=market
```

4. Configure o cron do Laravel Scheduler no servidor (uma execução por minuto):

```cron
* * * * * cd /caminho/do/sowdin && php artisan schedule:run >> /dev/null 2>&1
```

5. Acesse `/app/investments/market` com um usuário autenticado e pesquise um ticker.

## Rotas adicionadas

- `GET /app/investments/market` — tela de pesquisa e ativos já consultados.
- `GET /app/investments/market/{symbol}` — detalhe, cotação e gráficos.
- `GET /app/market-data/{symbol}/history` — série histórica JSON.
- `POST /app/market-data/{symbol}/refresh` — atualização manual autenticada e protegida por CSRF.

## Estrutura de dados

- `market_assets`: cadastro global do instrumento negociado (não pertence a um usuário).
- `market_quotes`: último snapshot recebido por ativo.
- `market_price_candles`: histórico OHLCV por ativo, intervalo e data.

Cotações e candles são dados compartilhados de mercado. Não devem ser usados como registros de compra ou posição de um usuário. As operações da carteira pessoal devem continuar vinculadas ao usuário e ao investimento correspondente.

## Comando de manutenção

```bash
php artisan market:refresh-quotes
php artisan market:refresh-quotes --history
```

O Scheduler já está configurado em `routes/console.php`: cotações a cada 30 minutos e histórico diário às 19:30. Ajuste a frequência para respeitar o plano contratado e o calendário de negociação. A execução do Scheduler depende do cron do servidor.

## Comportamento e limitações

- O primeiro acesso ao ativo tenta buscar cotação e histórico de 1 ano.
- Selecionar outro período/intervalo faz nova consulta ao provedor e persiste/atualiza candles com `updateOrCreate`.
- Se o provedor falhar, a aplicação mantém o último dado salvo; não inventa preço.
- `adjustedClose` é usado no gráfico de linha quando fornecido. Candles exibem OHLC recebido pelo provedor.
- A série de volume é exibida separadamente.
- O intervalo intradiário foi deliberadamente excluído da primeira versão para reduzir chamadas e aderir ao foco em cotações atrasadas.
- A biblioteca Lightweight Charts é carregada por CDN nesta primeira entrega. Para produção com política CSP restrita, instalar e empacotar pelo Vite.
- O seletor aceita tipos de ativos, mas a validação final de existência/cobertura é feita pela resposta do provedor.
- A tela de mercado lista ativos já consultados; não há ainda catálogo completo local nem autocomplete de todos os instrumentos.

## Segurança e comercialização

1. Nunca colocar `BRAPI_TOKEN` em Blade, JavaScript, localStorage ou respostas JSON.
2. Confirmar no contrato do provedor se o plano permite exibição/redistribuição dos dados a clientes do SaaS.
3. Não anunciar cotações em tempo real; exibir a hora de mercado e o horário de consulta.
4. Configurar rate limiting nas rotas públicas da aplicação caso haja exposição de endpoints externos; as rotas atuais exigem autenticação.
5. Avaliar uma fila para atualizar grandes carteiras e limitar concorrência, retentativas e consumo mensal.
6. Registrar indisponibilidade do provedor sem apagar o último snapshot válido.

## Próximas evoluções recomendadas

- Catálogo de ativos e autocomplete com endpoint de listagem do provedor.
- Jobs enfileirados por lote com controle de cota e rate limit.
- Tela administrativa para monitorar consumo, falhas e última sincronização.
- Integração de eventos corporativos e proventos.
- Relacionar cada ativo a operações pessoais para preço médio e retorno ponderado por dinheiro.
- Testes de integração usando `Http::fake()` para respostas da API.
- Empacotar Lightweight Charts pelo Vite em vez de CDN.

## Referências

- [Documentação de cotações brapi v2](https://brapi.dev/docs/acoes)
- [Documentação de histórico brapi v2](https://brapi.dev/docs/acoes/historico)
- [Lightweight Charts](https://www.tradingview.com/lightweight-charts/)
