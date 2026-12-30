# Marco · gestão de contratos

Aplicação independente para demonstrar rotinas de gestão contratual com PHP, Laravel e PostgreSQL. O fluxo acompanha contratos e medições, limita a aprovação pelo saldo disponível, registra decisões e mantém documentos em disco privado. Todo dado do seed é fictício.

![Painel do gestor após uma medição aprovada: saldo de R$ 2.750,00 e uma pendência](docs/img/dashboard-gestor.png)

## Capturas da demonstração

O roteiro abaixo começa com o seed local: contrato CT-042 de R$ 10.000,00, R$ 3.250,00 executados e duas medições pendentes de R$ 4.000,00. A imagem do painel e a lista mostram o resultado depois que o gestor aprova uma delas.

Capturas adicionais: [página inicial com resumo ilustrativo](docs/img/pagina-inicial.png), [lista de contratos](docs/img/contratos-ct042.png), [histórico da decisão](docs/img/historico-ct042.png) e [painel móvel em 390 px](docs/img/dashboard-movel.png).

## O que está implementado

- Painel Filament em português com indicadores de valores, medições pendentes e vencimentos próximos.
- Cadastro de órgãos, fornecedores, usuários e contratos, com filtros por órgão, fornecedor, vigência e período.
- Medição com numeração sequencial por contrato, rascunho, envio, aprovação e recusa com justificativa.
- Regras de perfil, autoria e área aplicadas nas políticas e nas ações de domínio.
- Valores monetários armazenados em centavos e saldo calculado a partir das medições aprovadas.
- Bloqueio transacional do contrato durante a decisão para impedir que duas aprovações gastem o mesmo saldo.
- Arquivos PDF, JPEG e PNG de até 5 MiB em armazenamento privado, com conferência do conteúdo e download restrito à área.
- Linha do tempo de contratos com eventos de cadastro, edição, anexos e transições de medição.
- Testes de regra, autorização, download privado e corrida concorrente usando processos e conexões PostgreSQL separados.

O perfil administrador representa uma conta de gestão da demonstração. Ele mantém órgãos, fornecedores e usuários, além de consultar contratos entre áreas. Esse perfil não recebe permissão implícita para aprovar medições. Aditivos, reajustes, retenções, dupla aprovação e integração com sistemas externos estão fora do escopo.

## Tecnologias

| Camada | Tecnologia |
| --- | --- |
| Backend | PHP 8.4, Laravel 13 |
| Dados | PostgreSQL 18 |
| Painel | Filament 5, Livewire 4, Tailwind CSS 4 |
| Acesso | Policies do Laravel, Spatie Laravel Permission |
| Testes | PHPUnit 12 |
| Build | Node.js 24, npm, Vite |

As dependências exatas estão em `composer.lock` e `package-lock.json`.

## Executar localmente

Requisitos: PHP 8.3 ou superior com `pdo_pgsql`, `mbstring`, `intl` e `zip`; Composer 2; Node.js 24; Docker Desktop ou PostgreSQL 18 local.

No PowerShell, a partir da raiz do repositório:

```powershell
Copy-Item .env.example .env
docker compose up -d postgres
composer install
php artisan key:generate
```

Edite `.env` e defina:

```dotenv
DB_PORT=55432
DB_DATABASE=demo_contratos
DB_USERNAME=postgres
DB_PASSWORD=local-only-change-me
```

Depois rode:

```powershell
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

Abra [http://127.0.0.1:8000](http://127.0.0.1:8000) e entre pelo link do painel. O seed local cria as contas abaixo, todas com a senha `demonstracao-local`:

| Perfil | Usuário | Uso |
| --- | --- | --- |
| Administrador | `admin@example.test` | Consulta administrativa da área |
| Gestor | `gestor@example.test` | Aprovação e recusa de medições |
| Fiscal | `fiscal@example.test` | Cadastro, edição e envio de medições próprias |
| Consulta | `consulta@example.test` | Leitura sem ações de alteração |
| Gestor de outra área | `outra-area@example.test` | Conferência do isolamento entre áreas |

As contas e a senha são geradas somente nos ambientes `local` e `testing`. Não reutilize a senha em outro ambiente.

## Testar

O Compose cria `demo_contratos`. Crie um banco separado para a suíte:

```powershell
docker compose exec postgres createdb -U postgres demo_contratos_test
$env:DB_PASSWORD = 'local-only-change-me'
php artisan test
vendor/bin/pint --test
composer validate --strict
npm run build
Remove-Item Env:DB_PASSWORD
```

O arquivo `phpunit.xml` aponta para `demo_contratos_test` na porta `55432`. `RefreshDatabase` apaga e recria tabelas de teste, então não altere esse nome para uma base que tenha dados a preservar.

## Decisão de saldo

Uma aprovação bloqueia o contrato no PostgreSQL, recarrega a medição sob bloqueio, valida perfil, área, autoria e estado, soma o executado aprovado e grava a decisão com o evento de auditoria na mesma transação. A mesma ordem de bloqueio é usada pelas demais transições. O teste concorrente abre dois processos PHP independentes e comprova que apenas uma medição que disputa o saldo é aprovada.

Veja [docs/architecture.md](docs/architecture.md) para os estados, limites de acesso e decisões de modelagem.

### Roteiro curto

1. Entre como `gestor@example.test` e abra **Medições**.
2. Aprove a medição 2, de R$ 4.000,00. O painel passa a mostrar R$ 2.750,00 de saldo.
3. Tente aprovar a medição 3. O sistema mantém a pendência e informa que o valor ultrapassa o saldo.
4. Abra **Histórico** para conferir a decisão registrada.

O ponto de bloqueio está em [ApproveMeasurement](app/Actions/Measurements/ApproveMeasurement.php); o teste com duas conexões PostgreSQL está em [ConcurrentApprovalTest](tests/Feature/Contracts/ConcurrentApprovalTest.php); as restrições de saldo, estado e datas estão em [add_contract_checks](database/migrations/2026_12_30_070001_add_contract_checks.php).

## Limites e segurança

Este projeto é um exercício de portfólio, não um sistema de produção ou uma recomendação jurídica. As contas, organizações, fornecedores e valores são sintéticos. Uploads não são públicos; a rota de download autentica e autoriza a área e envia cabeçalhos para evitar interpretação ativa do conteúdo. O repositório não contém credenciais de serviço nem dados de clientes.

Não há implantação hospedada nem integração com um órgão real. Para rever o comportamento, execute o sistema localmente com o seed e os testes descritos acima.
