# Gestão de contratos

Aplicação didática para aulas de desenvolvimento de software. O sistema reúne contratos, medições e documentos para explorar regras de aprovação, controle de saldo e autorização de acesso usando Laravel.

![Painel do gestor com saldo contratual e medições pendentes](docs/img/dashboard-gestor.png)

## Funcionalidades

- Cadastro de órgãos, fornecedores, usuários e contratos.
- Fluxo de medições com rascunho, envio, aprovação ou recusa justificada.
- Cálculo do saldo a partir das medições aprovadas, com proteção transacional contra aprovações concorrentes.
- Acesso por perfil, autoria e área, incluindo download autorizado de documentos.
- Painel com valores, pendências e vencimentos próximos.
- Histórico de alterações e decisões do contrato.

## Tecnologias

PHP 8.4, Laravel 13, PostgreSQL 18, Filament 5, Livewire 4, Tailwind CSS 4 e Spatie Laravel Permission.

## Executar localmente

Requisitos: PHP 8.3 ou superior com `pdo_pgsql`, `mbstring`, `intl` e `zip`; Composer 2; Node.js 24; Docker Desktop.

No PowerShell, na raiz do repositório:

```powershell
Copy-Item .env.example .env
docker compose up -d postgres
composer install
php artisan key:generate
```

No arquivo `.env`, configure a conexão local:

```dotenv
DB_PORT=55432
DB_DATABASE=demo_contratos
DB_USERNAME=postgres
DB_PASSWORD=local-only-change-me
```

Prepare o banco e inicie a aplicação:

```powershell
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

Acesse [http://127.0.0.1:8000](http://127.0.0.1:8000) e entre no painel com `gestor@example.test` e a senha `demonstracao-local`. Essa conta é criada pelo seed para uso local.

## Escopo

Os dados são fictícios. O sistema foi desenvolvido para fins didáticos e não representa uma solução comercial nem possui integração com órgãos reais. A modelagem e os fluxos estão descritos em [docs/architecture.md](docs/architecture.md).
