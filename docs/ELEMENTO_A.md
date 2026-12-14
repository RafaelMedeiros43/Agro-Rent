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
| A3 — Perfil | ✅ Feito |
| A4 — CRUD admin de utilizadores | ✅ Feito |
| A5 — Base da API (Sanctum), API `users` e página "Token da API" | ✅ Feito |
| A6 — Dashboard | ✅ Feito |
| A7 — README e segurança | ✅ Feito |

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

---

## A5 — Base da API (Sanctum), API `users` e página "Token da API"

**Objetivo:** a API REST do RF21 em `/api/v1/...`, autenticada com token, com erros sempre em JSON.
Vem antes do A3 porque o B e o C precisam desta base para as APIs deles.

### Como se usa a API
1. O utilizador entra no site e abre **"Token da API"** (navbar) → "Gerar token". O token aparece **uma só vez**.
2. Em cada pedido à API envia o cabeçalho `Authorization: Bearer <token>`.
3. `GET /api/v1/me` devolve o dono do token (serve para testar se o token funciona).

### Ficheiros
| Ficheiro | O que faz |
|---|---|
| `php artisan install:api` | Instalou o **Laravel Sanctum**, criou `routes/api.php`, `config/sanctum.php` e a migration dos tokens; ligou `api:` em `bootstrap/app.php`. |
| `database/migrations/2026_12_08_000003_create_personal_access_tokens_table.php` | Tabela dos tokens (renomeada para a data do A; os tokens são guardados com hash SHA-256). |
| `app/Models/User.php` | Trait `HasApiTokens` (`createToken()`, `tokens()`). |
| `routes/api.php` | Grupo `prefix('v1')`, nomes `api.v1.*`, `auth:sanctum`; `GET me`; `apiResource('users')` com `role:admin`. Zonas marcadas para o B e o C. |
| `bootstrap/app.php` (`withExceptions`) | Em `/api/*` responde sempre JSON: 401 `Não autenticado.`, 403 `Não tem permissão para esta operação.`, 404 `Recurso não encontrado.`, 422 de validação (`message` + `errors`) e 422 `{"message"}` para `BusinessRuleException`. |
| `app/Http/Controllers/Api/V1/MeController.php` | `GET /api/v1/me`. |
| `app/Http/Controllers/Api/V1/UserController.php` | `index` (paginado, `?search=` no nome, email ou NIF), `store` (201), `show`, `update` (palavra-passe vazia = fica a mesma), `destroy` (204). |
| `app/Http/Requests/Admin/UserRequest.php` | Validação do admin; vai ser reutilizado no CRUD da web (A4). Email e NIF únicos, ignorando o próprio ao editar. |
| `app/Http/Resources/UserResource.php` | JSON do utilizador: `id`, `name`, `email`, `address`, `phone`, `nif`, `role`, `created_at`. **Nunca** a palavra-passe. |
| `app/Services/UserService.php` | `delete()`: não deixa o admin apagar a própria conta (`BusinessRuleException`); apaga os tokens e o utilizador numa transação. |
| `app/Http/Controllers/ApiTokenController.php` + `resources/views/api-token/show.blade.php` | Página "Token da API": gerar (apaga o anterior), revogar, ver quando foi criado e usado pela última vez. |
| `routes/web.php`, `layouts/app.blade.php` | Rotas `/token-api` (`api-token.show/store/destroy`, com `auth` e `profile.completed`) e link na navbar. |

**Decisões e porquê:**
- **Sanctum** em vez de JWT: vem com o Laravel (`install:api`), guarda os tokens na base de dados com hash e
  permite revogá-los. O token é gerado na página do site, por isso a API não precisa de rota de login.
- **Um token por utilizador:** gerar outro apaga o anterior, e há o botão "Revogar". Menos tokens esquecidos a funcionar.
- **Erros JSON só em `/api/*`:** a web continua a mostrar páginas e mensagens flash.
- **Sem `profile.completed` na API:** esse middleware faz redirect para uma página, o que não faz sentido em JSON.
- **Remover utilizador:** ainda não recusa quem tem alugueres (fica marcado com `shortcut:` no `UserService`);
  junta-se quando o C trouxer `User::rentals()`.

### Testes
| Ficheiro | Testes |
|---|---|
| `tests/Feature/Api/ApiBaseTest.php` | `test_unauthenticated_request_returns_401_json`, token verdadeiro dá acesso, token inválido → 401, cliente em rota de admin → 403, inexistente → 404, `test_validation_error_returns_422_with_errors`, regra de negócio → 422 |
| `tests/Feature/Api/UserApiTest.php` | listar paginado sem palavra-passe, pesquisar, criar (201), ver, atualizar e mudar papel sem mudar a palavra-passe, email/NIF repetidos → 422, remover com os tokens (204) |
| `tests/Feature/Web/ApiTokenTest.php` | visitante → login, página sem token, gerar mostra uma vez e funciona na API, gerar outra vez invalida o antigo, revogar, link na navbar |

20 testes, escritos primeiro, vistos a falhar e depois a passar. A suite continua com as mesmas 16 falhas do
Elemento C (`Machine::rentals()`, `Rental`, `availableBetween()`).

### Para o B e o C
- Rotas da API deles dentro do grupo de `routes/api.php`, na sua zona (já tem `auth:sanctum`); admin com `->middleware('role:admin')`.
- Nos testes: `Sanctum::actingAs($user);` (em vez de `actingAs($user, 'api')`).
- Erros de regra de negócio: basta lançar `BusinessRuleException`; o 422 JSON é automático.

### Commit do A5 (sugerido)
`feat: base da API com Sanctum, API users e página do token`

### Como explicar na defesa (resumo)
> "A API usa o Laravel Sanctum. O utilizador gera o token numa página do site e envia-o como Bearer; o Sanctum
> guarda só o hash do token, e gerar outro ou revogar invalida o antigo. Todos os erros da API saem em JSON com
> mensagem em português, configurados num só sítio (`bootstrap/app.php`). A API de utilizadores é só para o admin
> e usa um Form Request e um Service que o CRUD da web também vai usar."

---

## A3 — Perfil

**Objetivo:** o utilizador consulta e atualiza os seus próprios dados (RF05), e quem tem o perfil incompleto
é mandado completá-lo.

### Ficheiros
| Ficheiro | O que faz |
|---|---|
| `routes/web.php` | `/perfil` (`profile.show`), `/perfil/editar` (`profile.edit`), `PUT /perfil` (`profile.update`), `PUT /perfil/palavra-passe` (`profile.password`). Só `auth`: **sem** `profile.completed`, porque é aqui que se completa o perfil (senão ficava em ciclo). |
| `app/Http/Controllers/ProfileController.php` | `show`, `edit`, `update` (volta à página pedida com `redirect()->intended()`), `updatePassword`. Usa sempre `$request->user()`: não há id na URL, por isso ninguém mexe no perfil de outro. |
| `app/Http/Requests/ProfileRequest.php` | Nome, email, morada, telefone (9 dígitos) e NIF (9 dígitos) obrigatórios; email e NIF únicos, ignorando os do próprio. Sem `role_id`. |
| `app/Http/Requests/PasswordRequest.php` | Pede a palavra-passe atual (regra `current_password`) e a nova confirmada. |
| `app/Http/Middleware/EnsureProfileIsCompleted.php` | Agora faz `redirect()->guest(route('profile.edit'))`: guarda a página pedida para voltar lá depois de gravar. |
| `app/Models/Role.php` | `label()`: "Administrador" ou "Cliente" para mostrar nas páginas. |
| `resources/views/profile/show.blade.php`, `edit.blade.php` | Ver os dados; editar (com aviso "Complete o seu perfil" quando faltam dados) e mudar a palavra-passe. |
| `resources/views/layouts/app.blade.php` | O nome do utilizador na navbar passa a ser o link para o perfil. |

**Decisões e porquê:**
- **O papel não se muda no perfil:** não está no `ProfileRequest`, por isso um `role_id` enviado à mão é ignorado
  (há um teste). Só o admin muda papéis (A4 / API `users`).
- **Pedir a palavra-passe atual** para a mudar: quem encontrar uma sessão aberta não consegue ficar com a conta.
- **O aviso de perfil incompleto está na página de edição** e não numa mensagem flash: assim aparece sempre que
  faltam dados, mesmo que a página seja recarregada, e não aparece duas vezes.
- **Depois de completar o perfil volta à página que tinha pedido** (`guest()` no middleware + `intended()` no controller).

### Testes
| Ficheiro | Testes |
|---|---|
| `tests/Feature/Web/ProfileTest.php` | visitante → login, ver os dados, atualizar, manter o próprio email/NIF, não mudar o papel, dados inválidos não gravam, perfil incompleto → formulário → volta à página pedida, mudar a palavra-passe, palavra-passe atual errada, link na navbar |
| `tests/Feature/Auth/RoleMiddlewareTest.php` | o teste do perfil incompleto passou a esperar o redirect para `profile.edit` |

10 testes novos, escritos primeiro, vistos a falhar e depois a passar. A suite continua com as mesmas 16 falhas do C.

### Commit do A3 (sugerido)
`feat: perfil do utilizador (ver, editar, completar, mudar palavra-passe)`

### Como explicar na defesa (resumo)
> "O perfil mexe sempre no utilizador autenticado, sem id na URL, por isso ninguém consegue editar o perfil de outro.
> O papel não está no Form Request, logo não se muda aqui. Quem tem o perfil incompleto é mandado pelo middleware
> `profile.completed` para o formulário e, depois de gravar, volta à página que queria abrir."

---

## Merge da `main` (antes do A6)

O A6 precisa do `Rental` e do `Payment` do C, que já estavam na `main`. Juntámos a `main` ao `feat/utilizadores`
(commit de merge feito pelo Tomás). Conflitos resolvidos:

| Ficheiro | Resolução |
|---|---|
| `app/Models/User.php` | O `User` do A (`role()`, `isAdmin()`, `hasCompletedProfile()`, `HasApiTokens`) + `rentals()` do C |
| `bootstrap/app.php` | O do A (aliases dos middlewares, erros JSON da API) |
| `routes/web.php` | Rotas do A + rotas do B e do C |
| `routes/api.php` | Estrutura do A com `auth:sanctum` + rotas do B e do C (antes `auth:api` do Auth0) |
| `resources/views/layouts/app.blade.php` | Navbar nova do tema (Miguel), com "Sair" por `POST` + `@csrf` e link para `api-token.show` |
| `resources/views/profile/show.blade.php`, `edit.blade.php` | As do A3 |

- Testes da API do B e do C: `actingAs($user, 'api')` → `actingAs($user, 'sanctum')` (só isso).
- Retiradas `profile/complete`, `profile/api-token`, `profile/_fields` (eram do fluxo Auth0 e não eram usadas).
- Ficaram as views `dashboard/*` (usadas no A6) e `admin/users/*` (para o A4), feitas pelo Miguel.
- Depois do merge: 262 testes, 0 falhas.

---

## A6 — Dashboard

**Objetivo (RF20):** para o admin, máquinas por estado, alugueres ativos e pendentes, devoluções em atraso,
máquinas mais alugadas e receita; para o cliente, os seus alugueres ativos, pendentes e passados.

### Ficheiros
| Ficheiro | O que faz |
|---|---|
| `app/Services/DashboardStats.php` | Um método por número: `machinesByStatus`, `activeRentalsCount`, `pendingRentalsCount`, `overdueRentals`, `topMachines`, `revenue`, `revenueByMonth`, `forClient`. |
| `app/Http/Controllers/DashboardController.php` | `index`: admin → `dashboard.admin` com os números; cliente → `dashboard.cliente` com `forClient()`. |
| `routes/web.php` | `GET /dashboard` (`dashboard`) com `auth` e `profile.completed`. |
| `AuthenticatedSessionController` | Depois do login vai para o dashboard (era a página inicial). |
| `resources/views/dashboard/*` | Feitas pelo Miguel no tema; não mudaram. Gráficos Chart.js: doughnut (máquinas por estado) e barras (receita por mês). |

**Decisões e porquê:**
- **"Alugueres ativos"** = estado `ativo` (máquina levantada e ainda não devolvida).
- **Devoluções em atraso** = `ativo` com `max_date_return` antes de hoje.
- **Máquinas mais alugadas** contam só `aprovado`, `ativo` e `devolvido`: um pedido rejeitado, cancelado ou ainda
  pendente não é um aluguer. Top 5, só máquinas com pelo menos um aluguer.
- **Receita** = soma dos pagamentos `pago`. **Receita por mês**: últimos 12 meses, sempre com os 12 meses (0 nos meses
  sem pagamentos), agrupada em PHP porque a função de datas do SQL é diferente no MySQL e no SQLite dos testes.
- **Poucas queries:** `machinesByStatus` é um só `GROUP BY`; `topMachines` usa `withCount`; os alugueres do cliente
  vêm numa só query e são separados em PHP; as relações usadas nas tabelas vêm com `with()` (sem N+1).

### Testes
| Ficheiro | Testes |
|---|---|
| `tests/Unit/Services/DashboardStatsTest.php` | máquinas por estado (com 0), ativos e pendentes, atrasados, mais alugadas (só as que aconteceram), receita só dos pagos, receita dos últimos 12 meses, `forClient` separa e só traz os do cliente |
| `tests/Feature/Web/DashboardTest.php` | visitante → login, admin vê o resumo e os atrasados, cliente vê só os seus, perfil incompleto → perfil, dashboard vazio abre sem erros |
| `tests/Feature/Auth/AuthenticationTest.php` | o login passou a ir para o dashboard |

12 testes novos, escritos primeiro, vistos a falhar e depois a passar. Suite completa: 274 testes, 0 falhas.

### Commit do A6 (sugerido)
`feat: dashboard do admin e do cliente (DashboardStats)`

### Como explicar na defesa (resumo)
> "Os números do dashboard estão todos no serviço `DashboardStats`, um método por pergunta, testados com o tempo fixo.
> O controller só escolhe a view conforme o papel. Contamos como alugadas só as máquinas com alugueres aprovados,
> ativos ou devolvidos, e a receita é a soma dos pagamentos pagos. As views e os gráficos Chart.js são do tema."

---

## A4 — CRUD admin de utilizadores

**Objetivo (RF04):** o admin cria, consulta, atualiza e remove utilizadores e atribui-lhes papéis.

### Ficheiros
| Ficheiro | O que faz |
|---|---|
| `routes/web.php` | `Route::resource('utilizadores', ...)` no grupo admin: `/admin/utilizadores` (nomes `admin.users.*`). |
| `app/Http/Controllers/Admin/UserController.php` | `index` (pesquisa + paginação), `create`, `store`, `show` (com os alugueres), `edit`, `update` (palavra-passe vazia = fica a mesma), `destroy` (via `UserService`; erro → `back()->with('error')`). |
| `app/Models/User.php` | `scopeSearch($term)`: nome ou email parecidos, ou NIF exato. Usado pela web e pela API (antes estava repetido no controller da API). |
| `app/Services/UserService.php` | `delete()` passa a recusar quem tem alugueres: "Não é possível remover: o utilizador tem alugueres." (saiu o `shortcut` do A5). |
| `app/Http/Controllers/Api/V1/UserController.php` | Usa o `scopeSearch`; o `DELETE` de quem tem alugueres dá 422. |
| `resources/views/admin/users/*` | Feitas pelo Miguel; adaptadas ao Breeze: saiu tudo o que era do Auth0 (coluna "Auth0", "recebe um email do Auth0", "email não pode ser alterado"); entrou a palavra-passe (inicial ao criar, opcional ao editar); a lista mostra se o perfil está completo. |

**Decisões e porquê:**
- **Mesmo `UserRequest` e mesmo `UserService` da API:** a web e a API validam e aplicam as regras da mesma forma.
- **Palavra-passe inicial definida pelo admin** (sem Auth0 não há email de convite); o utilizador pode mudá-la no perfil (A3).
- **Morada, telefone e NIF opcionais ao criar:** se ficarem vazios, o `profile.completed` pede-os ao utilizador quando entrar.
- **Remover:** nunca a própria conta, nunca quem tem alugueres (os pagamentos e o histórico têm de ficar). A FK
  `restrictOnDelete` também o impede, mas o serviço verifica antes para mostrar uma mensagem em pt em vez de um erro 500
  (caso crítico 5).
- O link "Utilizadores" já estava no menu de administração do tema (aparece porque a rota passou a existir).

### Testes
| Ficheiro | Testes |
|---|---|
| `tests/Feature/Admin/UserCrudTest.php` | cliente → 403, listar e pesquisar, criar com palavra-passe inicial, dados inválidos não gravam, ver com alugueres, mudar o papel sem mudar a palavra-passe, definir nova palavra-passe, remover, não remover a própria conta, não remover quem tem alugueres (sem 500), link no menu |
| `tests/Feature/Api/UserApiTest.php` | + `DELETE` de quem tem alugueres → 422 |

12 testes novos, escritos primeiro, vistos a falhar e depois a passar. Suite completa: 286 testes, 0 falhas.

### Commit do A4 (sugerido)
`feat: CRUD admin de utilizadores (RF04)`

### Como explicar na defesa (resumo)
> "O CRUD de utilizadores usa o mesmo Form Request e o mesmo Service que a API. As regras de remoção estão no
> `UserService`: o admin não se pode remover a si próprio nem remover quem tem alugueres; o controller apanha a
> `BusinessRuleException` e mostra a mensagem, por isso nunca aparece um erro 500."

---

## A7 — README, segurança e `docs/api.http`

**Objetivo (RNF01):** palavras-passe com hash seguro, HTTPS e proteção contra CSRF, injeção de SQL e XSS;
documentar como instalar, entrar e usar a API.

### Ficheiros
| Ficheiro | O que faz |
|---|---|
| `app/Providers/AppServiceProvider.php` | Em produção (`APP_ENV=production`), `URL::forceScheme('https')`: todos os links e redirecionamentos passam a HTTPS. |
| `.env.example` | `SESSION_SECURE_COOKIE` documentado (`true` em produção: o cookie de sessão só vai por HTTPS). |
| `README.md` | Saiu a secção do Auth0; entraram as contas demo (palavra-passe `password`), a autenticação (Breeze + Sanctum), a API (códigos 401/403/404/422) e a tabela de segurança. |
| `docs/api.http` | Exemplos de pedidos à API v1 (me, users, machines, rentals, payments) para a extensão REST Client. |

**Decisões e porquê:**
- **CSRF, XSS e SQL já estavam protegidos** pelo Laravel (`@csrf`, `{{ }}`, Eloquent com parâmetros). Não havia
  código a escrever, mas faltava a prova: os testes ficam a garantir que ninguém estraga isso mais tarde.
- **HTTPS só em produção:** em desenvolvimento o `php artisan serve` não tem certificado; forçar HTTPS lá partia tudo.
- Para testar o CSRF, o teste muda o ambiente para `production`, porque nos testes o Laravel desliga a verificação.

### Testes
| Ficheiro | Testes |
|---|---|
| `tests/Feature/SecurityTest.php` | POST sem token CSRF → 419; formulários de login e registo têm `_token`; nome `<script>` aparece escapado; pesquisa `' OR '1'='1` não devolve todos; em produção `url('/')` começa por `https://` |

5 testes novos. Os 4 primeiros passaram logo (a proteção já existia); o do HTTPS falhou e passou depois da
alteração no `AppServiceProvider`. Suite completa: 291 testes, 0 falhas.

### Commit do A7 (sugerido)
`docs: README, segurança (HTTPS) e exemplos da API`

### Como explicar na defesa (resumo)
> "As palavras-passe ficam com hash bcrypt. Contra CSRF, todos os formulários têm `@csrf` e um pedido sem token
> dá 419; contra XSS, o Blade escapa tudo com `{{ }}`; contra injeção de SQL, só usamos Eloquent com parâmetros.
> Em produção o `AppServiceProvider` força HTTPS. Cada uma destas proteções tem um teste no `SecurityTest`."

---

## A8 — Ajustes de interface: login com as cores do tema e Chart.js só no dashboard

**Objetivo (RNF04, desempenho):** as páginas de autenticação seguirem o tema do site (`DESIGN.md`) e as páginas
públicas não descarregarem o Chart.js, que só é usado no dashboard do admin.

### Ficheiros
| Ficheiro | O que faz |
|---|---|
| `resources/views/auth/login.blade.php` | Botão "Entrar" com `btn-primary` (verde do campo) em vez de `btn-success`; ligações "Esqueci-me da palavra-passe" e "Criar conta" em tamanho normal (sem `small`). |
| `resources/views/auth/register.blade.php` | Botão "Criar conta" com `btn-primary`; "Já tem conta? Entrar" em tamanho normal. |
| `resources/views/auth/forgot-password.blade.php` | Botão "Enviar ligação" com `btn-primary`; "Voltar a entrar" em tamanho normal. |
| `resources/views/auth/reset-password.blade.php` | Botão "Guardar palavra-passe" com `btn-primary`. |
| `resources/js/charts.js` (novo) | Importa o `chart.js/auto` e põe-no em `window.Chart`. É uma entrada do Vite à parte. |
| `resources/js/app.js` | Deixa de importar o Chart.js. Continua com o Bootstrap e ganha dois pequenos comportamentos dos formulários (o "Até" não deixa escolher antes do "De"; os campos `.js-autosubmit` submetem o formulário ao mudar). |
| `vite.config.js` | `resources/js/charts.js` acrescentado ao `input`. |
| `resources/views/dashboard/admin.blade.php` | `@vite('resources/js/charts.js')` no início do `@push('scripts')`, antes do script que desenha os gráficos. |

**Decisões e porquê:**
- **`btn-primary` em vez de `btn-success`:** no tema, o verde-folha (`success`, #4caf50) é para estados e destaques;
  as ações principais usam o verde do campo (`primary`). Assim o login tem o mesmo aspeto que o resto do site.
- **Ligações em tamanho normal:** os clientes são sobretudo agricultores mais velhos (`PRODUCT.md`); texto pequeno
  em ligações importantes dificulta a leitura.
- **Chart.js numa entrada à parte:** antes estava no `app.js`, que todas as páginas carregam. Agora o `app.js`
  passou de ~364 kB para ~143 kB e o Chart.js (~221 kB) só é descarregado no dashboard do admin. O dashboard do
  cliente não tem gráficos, por isso não o carrega.
- **Ordem dos scripts:** o `@vite` gera um `<script type="module">`, que só corre depois de a página ser lida, mas
  sempre antes do `DOMContentLoaded`. O script dos gráficos já esperava pelo `DOMContentLoaded`, por isso o
  `window.Chart` existe quando os gráficos são desenhados.

### Testes
Não houve testes novos: são alterações de aspeto e de carregamento de scripts, sem lógica nova. Os testes de
autenticação, perfil e dashboard continuam a passar, e a suite completa dá 324 testes, 0 falhas. Verificado no
servidor local: login de admin e de cliente, palavra-passe errada com a mensagem em pt, e o HTML do dashboard
do admin inclui o `charts.js` antes do script dos gráficos (a página inicial e o catálogo já não o incluem).

### Commit do A8 (sugerido)
`fix: login com as cores do tema e Chart.js só no dashboard`

### Como explicar na defesa (resumo)
> "As páginas do Breeze foram adaptadas ao tema: o botão principal é `btn-primary`, como no resto do site, e as
> ligações têm letra normal para serem fáceis de ler. O Chart.js passou para uma entrada do Vite separada
> (`charts.js`), incluída só no dashboard do admin com `@vite`; as outras páginas descarregam menos ~221 kB de
> JavaScript, o que conta nas ligações móveis das ilhas."
