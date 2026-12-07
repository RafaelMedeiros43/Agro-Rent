# AgroRent — Aluguer de máquinas agrícolas

Projeto de Programação Web 2026/2027 (Laravel 12 + MySQL + Eloquent, arquitetura MVC).

- Estrutura do projeto e divisão do trabalho: [`docs/ESTRUTURA_E_DIVISAO.md`](docs/ESTRUTURA_E_DIVISAO.md)
- Requisitos: [`docs/requisitos.txt`](docs/requisitos.txt)

## Requisitos da máquina

PHP 8.2 (XAMPP), Composer 2, Node 20+, MySQL 8.

## Instalação

```bash
composer install
npm install
npm run build
cp .env.example .env        # no Windows: copy .env.example .env
php artisan key:generate
```

No MySQL (Workbench), criar a base de dados:

```sql
CREATE DATABASE agrorent CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Preencher `DB_USERNAME` / `DB_PASSWORD` no `.env` e depois:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve            # http://localhost:8000
```

Durante o desenvolvimento, `npm run dev` recompila o CSS/JS automaticamente.

## Testes

```bash
php artisan test
```

Os testes usam SQLite em memória (ver `phpunit.xml`), não tocam na base de dados MySQL nem no Auth0.

## Arquitetura (MVC)

| Camada | Onde |
|---|---|
| **Model** | `app/Models` (Eloquent), `app/Enums` (estados) |
| **View** | `resources/views` (Blade + Bootstrap 5), layout em `layouts/app.blade.php` |
| **Controller** | `app/Http/Controllers` (web), `Admin/` (administração), `Api/V1/` (API REST) |
| Validação | `app/Http/Requests` (Form Requests) |
| Regras de negócio | `app/Services` |
| Autorização | `app/Http/Middleware` (papéis) + verificação de dono nos controllers |
| API (JSON) | `app/Http/Resources`, `routes/api.php` |

## Configuração do Auth0

*(a preencher pelo Elemento A)*
