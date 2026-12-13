# Elemento A — Utilizadores, autenticação, Dashboard e base da API (Tomás)

> **13/12/2026 — deixámos o Auth0** (não conseguimos um tenant). A autenticação passa a ser feita com
> **Laravel Breeze (Blade)**: email + palavra-passe. A API vai usar **Sanctum**. Escolhemos o Breeze e não o
> Jetstream porque o Jetstream obriga a Livewire ou Inertia, que o grupo combinou não usar.

Registo do que foi feito no código, passo a passo, no branch `feat/utilizadores`.
Atualizado no fim de cada passo. Serve para rever o trabalho e preparar a defesa.

| Passo | Estado |
|---|---|
| A1 — Tabelas, models, factory e seeders | ✅ Feito |
| A2 — Laravel Breeze (Blade) e middlewares `role` / `profile.completed` | ✅ Feito |
| A3 — Perfil e página "Token da API" | ⏳ Por fazer |
| A4 — CRUD admin de utilizadores | ⏳ Por fazer |
| A5 — Base da API (Sanctum) e API `users` | ⏳ Por fazer |
| A6 — Dashboard | ⏳ Por fazer |
| A7 — README e segurança | ⏳ Por fazer |

---

## A1 — Tabelas, models, factory e seeders

**Objetivo:** criar as tabelas `roles` e `users` como o grupo combinou em `docs/CONTRATOS.md`.
É o primeiro passo de todos: as tabelas do Elemento C (`rentals`) têm chave estrangeira para `users`,
e os testes do Elemento B criam utilizadores com `User::factory()->admin()`.

### 1. Migrations

| Ficheiro | O que faz |
|---|---|
| `database/migrations/0001_01_01_000000_create_sessions_table.php` | Era a `create_users_table` do Laravel. Agora só cria `sessions` (por isso mudou de nome). |
| `database/migrations/2026_12_08_000001_create_roles_table.php` | Tabela `roles`: `id`, `name` (único), `description`. |
| `database/migrations/2026_12_08_000002_create_users_table.php` | Tabela `users` final e tabela `password_reset_tokens`. |

Colunas da `users`: `id`, `role_id` → `roles`, `name`, `email` (único), `email_verified_at` (pode ser nulo),
`password`, `address`, `phone`, `nif char(9)` (único, pode ser nulo), `remember_token`, timestamps.

**Decisões e porquê:**
- **Com `password` e `password_reset_tokens`:** o login e o "Esqueci-me da palavra-passe" são do Laravel Breeze.
  (Na primeira versão do A1 não existiam porque o login era no Auth0; saiu também a coluna `auth0_id`.)
- **`password_reset_tokens` está na mesma migration da `users`:** tudo o que é dos utilizadores fica num só sítio.
- **A `users` foi movida para a data `2026_12_08`** em vez de ser alterada com uma migration nova: assim a tabela
  está definida num só sítio e a `roles` já existe quando a `users` cria a chave estrangeira `role_id`.
  A ordem fica: utilizadores (A, 08) → inventário (B, 09) → alugueres (C, 10).
- **`role_id` obrigatório** com `restrictOnDelete()`: não se pode apagar um papel que tenha utilizadores.
- **Morada, telefone e NIF podem ficar vazios:** quem se regista pode ainda não os ter preenchido
  (completa o perfil a seguir, no A3; o middleware `profile.completed` obriga a isso).

### 2. Models

**`app/Models/Role.php`**
- Constantes `Role::ADMIN = 'admin'` e `Role::CLIENTE = 'cliente'` — usadas em todo o lado em vez de escrever o texto.
- `users()` — os utilizadores com este papel.

**`app/Models/User.php`**
- `role()` — o papel do utilizador.
- `isAdmin()` — `true` se o papel for `admin`.
- `hasCompletedProfile()` — `true` só se morada, telefone e NIF estiverem preenchidos (texto vazio conta como vazio,
  por isso usa `filled()`).
- `password` está em `$fillable` e em `$hidden` (nunca aparece no JSON da API).
- Cast `'password' => 'hashed'`: a palavra-passe é cifrada automaticamente ao gravar (nunca fica em texto).

### 3. Factory — `database/factories/UserFactory.php`

- Por omissão cria um **cliente com perfil completo** (telefone `9xxxxxxxx`, NIF de 9 dígitos único) com a
  palavra-passe `password` (cifrada uma só vez e reaproveitada, para os testes serem rápidos).
- Estados: `admin()`, `cliente()`, `incompleteProfile()` (sem morada, telefone e NIF).
- O papel é procurado pelo nome e criado se faltar (`Role::firstOrCreate`) — nos testes não é preciso criar papéis à mão,
  e criar dois admins não repete o papel.

### 4. Seeders

| Seeder | O que cria |
|---|---|
| `RoleSeeder` | Papéis `admin` e `cliente` (pode correr várias vezes sem repetir). |
| `UserSeeder` | Admin (`ADMIN_EMAIL`), cliente de demonstração (`DEMO_CLIENT_EMAIL`) e 20 clientes de exemplo. |
| `DatabaseSeeder` | Ordem: `RoleSeeder`, `UserSeeder` → `CatalogSeeder`, `MachineSeeder` (B). Saiu o "Test User" do Laravel. |

- Todas as contas criadas pelos seeders têm a palavra-passe **`password`** (só para demonstração; está no README).
- Admin e demo usam `firstOrCreate` pelo email, por isso não ficam repetidos.
- Se os emails do `.env` estiverem vazios, usam `admin@agrorent.test` e `cliente@agrorent.test`.

### 5. Testes

| Ficheiro | Testes |
|---|---|
| `tests/Unit/Models/UserTest.php` | `test_user_role_helpers` (também verifica que a palavra-passe fica cifrada), `test_perfil_completo_so_com_morada_telefone_e_nif`, `test_factory_cria_admin_e_cliente`, `test_factory_por_omissao_cria_cliente_com_perfil_completo` (palavra-passe `password`, escondida no JSON), `test_factory_perfil_incompleto`, `test_tabelas_para_login_com_palavra_passe` |
| `tests/Feature/UtilizadoresSeederTest.php` | `test_roles_admin_e_cliente`, `test_admin_e_cliente_demo` (entram com `password`), `test_ha_pelo_menos_20_clientes`, `test_user_seeder_pode_correr_duas_vezes_sem_repetir_admin_e_demo` |

Cada teste foi escrito primeiro, visto a falhar e depois a passar.
`migrate:fresh --seed` correu duas vezes seguidas sem erros (2 papéis, 22 utilizadores, 200 máquinas).

**O que ainda falha na suite e porquê (não é do A1):**
- Testes do B com "Target class [profile.completed] does not exist" → middleware do **A2**.
- Testes com `Rental` / `availableBetween()` → código do **Elemento C** (ainda não está na `main`).

### Commits do A1
1. `Migrations + Models` — CLAUDE.md, migrations, `Role`, `User`, `UserTest`
2. `UserFactory com estados admin, cliente e perfil incompleto`
3. `feat: RoleSeeder e UserSeeder (admin, cliente demo e 20 clientes)` — *(por fazer)*
4. `refactor: trocar Auth0 por palavra-passe (Breeze) nas tabelas, User, factory e seeders` — *(por fazer)*

### Como explicar na defesa (resumo)
> "O login é com email e palavra-passe (Laravel Breeze); a palavra-passe é guardada cifrada pelo cast `hashed`.
> Cada utilizador tem um papel (`admin` ou `cliente`) numa tabela `roles`. O `User` tem métodos pequenos —
> `isAdmin()` e `hasCompletedProfile()` — que os middlewares e as views vão usar. A factory e os seeders criam
> contas com a palavra-passe `password` para os testes e a demonstração."

---

## A2 — Laravel Breeze (Blade) e middlewares `role` / `profile.completed`

**Objetivo:** entrar e sair (RF01), recuperar a palavra-passe por email (RF02), auto-registo como cliente (RF03)
e restringir as páginas por papel (RNF02).

### Como usámos o Breeze
- `composer require laravel/breeze --dev` instala o pacote, mas **não corremos `php artisan breeze:install`**:
  esse comando troca o Bootstrap por Tailwind e reescreve o layout, o `routes/web.php` e o `package.json`
  (estragava as páginas do B).
- Copiámos só o que precisamos de `vendor/laravel/breeze/stubs/default` (controllers, `LoginRequest`, rotas e testes),
  traduzimos e adaptámos. As views foram feitas de novo em **Bootstrap**, com o componente `x-form.input` do B.
- Ficou de fora o que não está nos requisitos: verificação de email, confirmar palavra-passe e perfil (o perfil é o A3).

### Ficheiros
| Ficheiro | O que faz |
|---|---|
| `routes/auth.php` (incluído em `routes/web.php`) | `/entrar`, `/registar`, `/sair`, `/recuperar-palavra-passe`, `/nova-palavra-passe/{token}`. URLs em pt, nomes do Breeze (`login`, `register`, `logout`, `password.request`, `password.email`, `password.reset`, `password.store`). |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | Login (regenera a sessão) e logout (invalida a sessão e o token CSRF). |
| `app/Http/Controllers/Auth/RegisteredUserController.php` | Cria o utilizador **sempre como cliente** e inicia a sessão. |
| `app/Http/Controllers/Auth/PasswordResetLinkController.php` | Envia o email com a ligação (token em `password_reset_tokens`). |
| `app/Http/Controllers/Auth/NewPasswordController.php` | Valida o token e grava a nova palavra-passe. |
| `app/Http/Requests/Auth/LoginRequest.php` | Valida e tenta o login; bloqueia ao fim de 5 tentativas erradas (por email + IP). |
| `app/Http/Requests/Auth/RegisterRequest.php` | Nome, email único, morada, telefone (9 dígitos), NIF (9 dígitos, único), palavra-passe confirmada. |
| `app/Http/Middleware/EnsureUserHasRole.php` (`role`) | `role:admin` → 403 para quem não tem o papel. Aceita vários: `role:admin,cliente`. |
| `app/Http/Middleware/EnsureProfileIsCompleted.php` (`profile.completed`) | Sem morada/telefone/NIF → volta à página inicial com uma mensagem de erro. |
| `bootstrap/app.php` | Regista os nomes curtos `role` e `profile.completed`. |
| `resources/views/auth/*.blade.php` | `login`, `register`, `forgot-password`, `reset-password` (Bootstrap). |
| `resources/views/layouts/app.blade.php` | Navbar: "Entrar"/"Registar" ou nome + "Sair"; "Administração" só para o admin. |

**Decisões e porquê:**
- **O papel não vem do formulário:** o controller junta `role_id` de `cliente` depois da validação, por isso mesmo
  que alguém envie `role_id` à mão não consegue ficar admin (há um teste para isto).
- **O registo pede logo morada, telefone e NIF** porque o RF03 diz que são guardados no registo.
  O `profile.completed` fica para utilizadores criados pelo admin (A4) sem esses dados.
- **`profile.completed` manda para a página inicial** por agora; quando existir o formulário do perfil (A3),
  passa a mandar para lá.
- **Depois de entrar vai para a página inicial** (o dashboard só aparece no A6).
- **Segurança:** palavra-passe com hash bcrypt (cast `hashed`), sessão regenerada no login, limite de tentativas,
  `@csrf` em todos os formulários e logout por `POST`.

### Testes (`tests/Feature/Auth/`)
| Ficheiro | Testes |
|---|---|
| `AuthenticationTest.php` | página de login, entrar, palavra-passe errada, sair, navbar conforme o papel |
| `RegistrationTest.php` | página de registo, regista como cliente com perfil completo, não dá para escolher o papel, registo inválido não cria nada |
| `PasswordResetTest.php` | página do pedido, envio do email, página da nova palavra-passe, mudar com token válido |
| `RoleMiddlewareTest.php` | visitante → login, admin entra, cliente → 403, perfil incompleto → página inicial com erro |

17 testes, escritos primeiro, vistos a falhar e depois a passar. Na suite passámos de 51 para 16 falhas; as 16 que
faltam são todas do Elemento C (`Machine::rentals()`, `Rental`, `availableBetween()`), que ainda não está na `main`.

### Commit do A2 (sugerido)
`feat: autenticação com Laravel Breeze (Blade) e middlewares role e profile.completed`

### Como explicar na defesa (resumo)
> "Usámos o Laravel Breeze para o login, o registo e a recuperação da palavra-passe, mas só os controllers e as rotas,
> porque o instalador trocava o Bootstrap por Tailwind. Quem se regista é sempre cliente: o papel é posto no
> controller, nunca vem do formulário. As áreas reservadas usam dois middlewares meus: `role:admin` dá 403 a quem
> não é admin, e `profile.completed` obriga a ter morada, telefone e NIF."
