# Elemento A — Utilizadores, autenticação, Dashboard e base da API (Tomás)

> **13/12/2026 — deixámos o Auth0** (não conseguimos um tenant). A autenticação passa a ser feita com
> **Laravel Breeze (Blade)**: email + palavra-passe. A API vai usar **Sanctum**. Escolhemos o Breeze e não o
> Jetstream porque o Jetstream obriga a Livewire ou Inertia, que o grupo combinou não usar.

Registo do que foi feito no código, passo a passo, no branch `feat/utilizadores`.
Atualizado no fim de cada passo. Serve para rever o trabalho e preparar a defesa.

| Passo | Estado |
|---|---|
| A1 — Tabelas, models, factory e seeders | ✅ Feito |
| A2 — Laravel Breeze (Blade) e middlewares `role` / `profile.completed` | ⏳ Por fazer |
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
