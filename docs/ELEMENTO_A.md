# Elemento A — Utilizadores, Auth0, Dashboard e base da API (Tomás)

Registo do que foi feito no código, passo a passo, no branch `feat/utilizadores`.
Atualizado no fim de cada passo. Serve para rever o trabalho e preparar a defesa.

| Passo | Estado |
|---|---|
| A1 — Tabelas, models, factory e seeders | ✅ Feito |
| A2 — Auth0 e middlewares `role` / `profile.completed` | ⏳ Por fazer |
| A3 — Perfil e página "Token da API" | ⏳ Por fazer |
| A4 — CRUD admin de utilizadores (Auth0 Management API) | ⏳ Por fazer |
| A5 — Base da API e API `users` | ⏳ Por fazer |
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
| `database/migrations/2026_12_08_000002_create_users_table.php` | Tabela `users` final. |

Colunas da `users`: `id`, `role_id` → `roles`, `auth0_id` (único, pode ser nulo), `name`, `email` (único),
`address`, `phone`, `nif char(9)` (único, pode ser nulo), `remember_token`, timestamps.

**Decisões e porquê:**
- **Sem `password` nem `password_reset_tokens`:** o login e a recuperação de palavra-passe são feitos no Auth0.
- **A `users` foi movida para a data `2026_12_08`** em vez de ser alterada com uma migration nova: assim a tabela
  está definida num só sítio e a `roles` já existe quando a `users` cria a chave estrangeira `role_id`.
  A ordem fica: utilizadores (A, 08) → inventário (B, 09) → alugueres (C, 10).
- **`role_id` obrigatório** com `restrictOnDelete()`: não se pode apagar um papel que tenha utilizadores.
- **Morada, telefone e NIF podem ficar vazios:** quem entra pela primeira vez pelo Auth0 ainda não os preencheu
  (completa o perfil a seguir, no A3).

### 2. Models

**`app/Models/Role.php`**
- Constantes `Role::ADMIN = 'admin'` e `Role::CLIENTE = 'cliente'` — usadas em todo o lado em vez de escrever o texto.
- `users()` — os utilizadores com este papel.

**`app/Models/User.php`**
- `role()` — o papel do utilizador.
- `isAdmin()` — `true` se o papel for `admin`.
- `hasCompletedProfile()` — `true` só se morada, telefone e NIF estiverem preenchidos (texto vazio conta como vazio,
  por isso usa `filled()`).
- Saíram `password`, `email_verified_at` e o cast `hashed`.

### 3. Factory — `database/factories/UserFactory.php`

- Por omissão cria um **cliente com perfil completo** (telefone `9xxxxxxxx`, NIF de 9 dígitos único, sem `auth0_id`).
- Estados: `admin()`, `cliente()`, `incompleteProfile()` (sem morada, telefone e NIF).
- O papel é procurado pelo nome e criado se faltar (`Role::firstOrCreate`) — nos testes não é preciso criar papéis à mão,
  e criar dois admins não repete o papel.

### 4. Seeders

| Seeder | O que cria |
|---|---|
| `RoleSeeder` | Papéis `admin` e `cliente` (pode correr várias vezes sem repetir). |
| `UserSeeder` | Admin (`ADMIN_EMAIL`), cliente de demonstração (`DEMO_CLIENT_EMAIL`) e 20 clientes de exemplo. |
| `DatabaseSeeder` | Ordem: `RoleSeeder`, `UserSeeder` → `CatalogSeeder`, `MachineSeeder` (B). Saiu o "Test User" do Laravel. |

- Os seeders **nunca chamam o Auth0**: o `auth0_id` fica vazio e a conta liga-se pelo email no primeiro login (A2).
- Admin e demo usam `firstOrCreate` pelo email, por isso não ficam repetidos.
- Se os emails do `.env` estiverem vazios, usam `admin@agrorent.test` e `cliente@agrorent.test`.

### 5. Testes

| Ficheiro | Testes |
|---|---|
| `tests/Unit/Models/UserTest.php` | `test_user_role_helpers`, `test_perfil_completo_so_com_morada_telefone_e_nif`, `test_factory_cria_admin_e_cliente`, `test_factory_por_omissao_cria_cliente_com_perfil_completo`, `test_factory_perfil_incompleto` |
| `tests/Feature/UtilizadoresSeederTest.php` | `test_roles_admin_e_cliente`, `test_admin_e_cliente_demo`, `test_ha_pelo_menos_20_clientes`, `test_user_seeder_pode_correr_duas_vezes_sem_repetir_admin_e_demo` |

Cada teste foi escrito primeiro, visto a falhar e depois a passar.
`migrate:fresh --seed` correu duas vezes seguidas sem erros (2 papéis, 22 utilizadores, 200 máquinas).

**O que ainda falha na suite e porquê (não é do A1):**
- Testes do B com "Target class [profile.completed] does not exist" → middleware do **A2**.
- Testes com `Rental` / `availableBetween()` → código do **Elemento C** (ainda não está na `main`).

### Commits do A1
1. `Migrations + Models` — CLAUDE.md, migrations, `Role`, `User`, `UserTest`
2. `UserFactory com estados admin, cliente e perfil incompleto`
3. `feat: RoleSeeder e UserSeeder (admin, cliente demo e 20 clientes)` — *(por fazer)*

### Como explicar na defesa (resumo)
> "Tirei a palavra-passe da tabela `users` porque o login é no Auth0; cada utilizador tem um papel (`admin` ou
> `cliente`) numa tabela `roles`. O `User` tem métodos pequenos — `isAdmin()` e `hasCompletedProfile()` — que os
> middlewares e as views vão usar. A factory e os seeders criam utilizadores sem tocar no Auth0, para os testes e o
> `migrate:fresh --seed` funcionarem offline."
