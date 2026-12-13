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

Os testes usam SQLite em memória (ver `phpunit.xml`), não tocam na base de dados MySQL nem na rede.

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

## Contas de demonstração

Criadas pelo `php artisan migrate:fresh --seed`. Palavra-passe de todas: **`password`**.

| Papel | Email |
|---|---|
| Administrador | `ADMIN_EMAIL` do `.env` (por omissão `admin@agrorent.test`) |
| Cliente demo (com alugueres em vários estados) | `DEMO_CLIENT_EMAIL` do `.env` (por omissão `cliente@agrorent.test`) |

Há ainda pelo menos 20 clientes gerados pela factory, também com a palavra-passe `password`.

## Autenticação

- **Web:** Laravel Breeze (Blade), com email e palavra-passe (registo, entrar, sair, recuperar palavra-passe).
  Quem se regista fica sempre com o papel `cliente`. Antes de usar a aplicação, o cliente tem de completar
  o perfil (morada, telefone, NIF).
- **API:** Laravel Sanctum. Cada utilizador gera o seu token no menu **"Token da API"** e envia-o no cabeçalho
  `Authorization: Bearer <token>`.

## API REST (`/api/v1`)

Exemplos prontos a correr em [`docs/api.http`](docs/api.http) (extensão REST Client do VS Code).
As respostas são sempre JSON. Os erros também, com a mensagem em português:

| Código | Quando |
|---|---|
| 401 | sem token ou com token inválido |
| 403 | sem permissão (ex.: cliente numa rota de admin, ou um aluguer de outro cliente) |
| 404 | o recurso não existe |
| 422 | dados inválidos ou regra de negócio recusada (ex.: máquina já alugada nessas datas) |

## Segurança (RNF01)

| Ameaça | Proteção |
|---|---|
| Palavras-passe roubadas da BD | hash **bcrypt** (cast `hashed` no `User`); os tokens da API também só ficam guardados em hash |
| Força bruta no login | 5 tentativas por email + IP, depois bloqueia 60 s |
| CSRF | `@csrf` em todos os formulários; um pedido sem token é recusado com **419** |
| XSS | todo o texto é mostrado com `{{ }}` do Blade, que escapa o HTML |
| Injeção de SQL | só Eloquent / query builder com parâmetros, nunca input do utilizador colado no SQL |
| Comunicação | em produção (`APP_ENV=production`) todos os links usam **HTTPS** (`URL::forceScheme` no `AppServiceProvider`); pôr também `SESSION_SECURE_COOKIE=true` no `.env` |
| Acessos | middleware `role:admin` nas rotas de administração; o dono de cada aluguer/pagamento é verificado no controller |

Os testes destas proteções estão em `tests/Feature/SecurityTest.php`.
