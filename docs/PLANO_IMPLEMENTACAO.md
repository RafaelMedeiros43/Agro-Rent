# AgroRent — Plano de implementação por elemento

> Para os 3 elementos do grupo. Complementa o `ESTRUTURA_E_DIVISAO.md` (regras de negócio e modelo de dados)
> e o `CONTRATOS.md` (nomes exatos que cada parte usa da outra). **Entrega: sexta 11/12. Defesa: 18/12.**

---

## 0. Onde estamos (quarta 09/12, fim do dia)

| Elemento | Na `main` | Em branches por juntar |
|---|---|---|
| Todos | Esqueleto: Laravel 12, layout, `Format`, `HomeController`, 3 testes | — |
| A | — | — |
| B | — | — |
| C | — | `feat/alugueres-modelos` → `feat/alugueres-seeders` → `feat/alugueres-regras` (C1–C3 feitos: enums, `BusinessRuleException`, migrations `payments`/`rentals`, models, factories, `RentalSeeder`, `AvailabilityService`, preço, `submitCart`, `PaymentService::recalculate`); `feat/contratos-alugueres` (`docs/CONTRATOS.md` + testes de contrato) |

**O bloqueio principal:** as migrations do C têm FKs para `users` (A) e `machines` (B). Até o A e o B
juntarem as suas migrations à `main`, as branches do C não conseguem entrar. Por isso a **primeira coisa de
quinta de manhã** é o A e o B fazerem merge dos modelos (passos A1 e B1).

## 1. Ordem de merge na `main` (obrigatória)

1. `feat/contratos-alugueres` (só docs e testes que saltam enquanto as partes não existem)
2. **A1** — `roles`, `users`, `Role`, `User`, `UserFactory` (`2026_12_08_…`)
3. **B1** — inventário: migrations, models, enum `MachineStatus`, factories (`2026_12_09_…`)
4. **C1–C3** — `feat/alugueres-regras` (já contém as duas anteriores do C) (`2026_12_10_…`)
5. Daí em diante, qualquer ordem, desde que cada PR tenha `php artisan test` a passar.

Cada PR é revisto por outro elemento antes do merge. Depois de cada merge, os outros fazem
`git pull` na `main` e `git rebase main` (ou merge) na sua branch.

---

## 2. Elemento A — Utilizadores, Auth0, Dashboard, base da API

| # | Branch | O quê | Testes que têm de passar | Depende de |
|---|---|---|---|---|
| **A1** | `feat/utilizadores-modelos` | Migration `roles`; alterar a `users` (sem `password`, com `auth0_id`, `address`, `phone`, `nif char(9)`, `role_id`); apagar `password_reset_tokens`; `Role` (`ADMIN`, `CLIENTE`), `User` (`role()`, `isAdmin()`, `hasCompletedProfile()`); `UserFactory` com `admin()`, `cliente()`, `incompleteProfile()`; `RoleSeeder`, `UserSeeder` (`ADMIN_EMAIL`, `DEMO_CLIENT_EMAIL` + 20 clientes) | `test_user_role_helpers`; `ContratoUtilizadoresTest` | — **(fazer primeiro, quinta de manhã cedo)** |
| **A2** | `feat/auth0` | `auth0/login` v7; `config/auth.php` com guards Auth0 quando `AUTH0_ENABLED=true` e `session` quando `false`; `App\Auth0\UserRepository` (`fromSession`, `fromAccessToken`; ligação por email só com `email_verified`); middleware `role` e `profile.completed` em `bootstrap/app.php`; grupo de rotas `admin.` | `UserRepositoryTest` (5 testes), `RoleMiddlewareTest` | A1 |
| **A3** | `feat/perfil` | `ProfileController` + `ProfileRequest` (NIF 9 dígitos, telefone): completar, ver, editar perfil; página "Token da API"; navbar por papel com `@if (Route::has(...))` | `ProfileTest` (4 testes) | A2 |
| **A4** | `feat/admin-utilizadores` | Contrato `Auth0UserManager` + `ManagementUserManager` + `FakeAuth0UserManager` (testes); `Admin\UserController` (CRUD, pesquisa, mudar papel; não apagar o próprio nem quem tem alugueres; rollback se o Auth0 falhar) | `UserCrudTest` (6 testes) | A2; `Rental` do C para "tem alugueres" |
| **A5** | `feat/api-base` | `routes/api.php` com `prefix('v1')`, `auth:api`; erros JSON 401/403/404/422 em `bootstrap/app.php`; `BusinessRuleException` → 422; API `users` (CRUD, `UserResource`) | `test_unauthenticated_request_returns_401_json`, `test_validation_error_returns_422_with_errors`, testes da API `users` | A2 — **até quinta à tarde**, porque B e C precisam disto para a API deles |
| **A6** | `feat/dashboard` | `DashboardStats` (máquinas por estado, ativos, pendentes, atrasados, top 5, receita, receita por mês, `forClient`); `DashboardController`; views admin (Chart.js: doughnut + barras) e cliente | `DashboardStatsTest`, `DashboardTest` | B1 e C1 na `main` |
| **A7** | `docs/readme-seguranca` | README (instalação, Auth0 passo a passo, contas demo, como testar a API, mapa RF→código); `URL::forceScheme('https')` em produção; `docs/api.http` | `SecurityTest` (CSRF 419, escape XSS, HTTPS) | tudo — **sexta de manhã** |

**Prioridade se faltar tempo:** A1 → A2 → A5 → A3 → A6 → A4 → A7. O A4 (Management API) é o que mais
pode correr mal; se o Auth0 der problemas, deixar o CRUD local a funcionar e o fake nos testes.

---

## 3. Elemento B — Inventário e catálogo

| # | Branch | O quê | Testes que têm de passar | Depende de |
|---|---|---|---|---|
| **B1** | `feat/inventario-modelos` | Enum `MachineStatus` (`label`, `badge`); migrations `categories`, `equipment_models`, `locations`, `machines`, `maintenance_logs` (datas `2026_12_09_…`); models com relações, casts e accessors `display_name`, `cover_image_url`; factories (`Machine::factory()` cria modelo/categoria/localização; `status()`); `MaintenanceLog::factory()` | `test_machine_belongs_to_model_category_and_location`, `test_machine_casts`; `ContratoInventarioTest` | — **(quinta de manhã cedo, logo a seguir ao A1)** |
| **B2** | `feat/inventario-seeders` | `CatalogSeeder` (6 categorias, modelos das 6 marcas, 6 localizações dos Açores), `MachineSeeder` (200 máquinas, matrícula `AA-00-AA` única, preço 40–600), manutenções; SVG por categoria em `public/images/placeholders/` | partes do `SeederTest` (`Machine::count() >= 200`) | B1 |
| **B3** | `feat/admin-catalogo` | CRUD admin de Categorias, Localizações, Modelos (Form Requests, sem `show`); componentes `components/form/*`; apagar com dependentes → erro em pt, nunca 500 | `CatalogCrudTest` (create/update/delete × 3, validação, `test_cannot_delete_category_with_models`, cliente 403) | B1, A2 (middleware `role`) |
| **B4** | `feat/admin-maquinas` | CRUD de Máquinas com várias fotos (`store('machines','public')`, `remove_photos`), mudança manual de estado (`admin.machines.status`), página `show` com histórico de manutenções e alugueres; `MaintenanceService::create` (usa `rentals()->blocking()` do C) + rotas aninhadas de manutenção | `MachineCrudTest`, `MaintenanceTest`, `MaintenanceServiceTest` | B3; C1–C3 na `main` |
| **B5** | `feat/catalogo-publico` | `CatalogController` + `CatalogFilterRequest`: filtros (categoria, marca, modelo, localização, preço, datas com `availableBetween`), `paginate(12)->withQueryString()`, eager loading; página de detalhe com carrossel, períodos ocupados e formulário **POST `cart.add`** (`machine_id`, `start_date`, `end_date`) | `CatalogTest` (8 testes, incluindo `test_catalog_query_count_is_bounded`) | B1; `scopeAvailableBetween` do C |
| **B6** | `feat/api-inventario` | API v1 `categories`, `equipment-models`, `locations`, `machines` (mesmos filtros + paginação), `maintenance-logs`; escrita só `role:admin`; API Resources | `test_list_machines_paginated_json`, `test_admin_crud_category`, `test_cliente_cannot_create_category` | A5 |

**Prioridade se faltar tempo:** B1 → B2 → B5 → B3 → B4 → B6. O catálogo público (B5) é o que o C precisa
para o botão "Adicionar ao carrinho"; deve estar pronto quinta ao fim do dia.

---

## 4. Elemento C — Alugueres e Pagamentos

| # | Branch | O quê | Testes que têm de passar | Estado / depende de |
|---|---|---|---|---|
| C1 | `feat/alugueres-modelos` | Enums, `BusinessRuleException`, migrations, `Payment`, `Rental`, `User::rentals()`, `Machine::rentals()` | `StatusEnumsTest`, `AlugueresRelationshipsTest` | **Feito.** Falta merge (depois de A1 e B1) |
| C2 | `feat/alugueres-seeders` | Factories, `RentalSeeder` | `RentalSeederTest` | **Feito.** Idem |
| C3 | `feat/alugueres-regras` | `AvailabilityService`, `scopeAvailableBetween`, preço, `submitCart`, `recalculate` | `AvailabilityServiceTest`, `RentalSubmitTest`, `PaymentServiceTest` | **Feito.** Abrir 1 PR desta branch (inclui C1 e C2) |
| **C4** | `feat/alugueres-ciclo` | `approve` (com `lockForUpdate` e nova verificação de conflitos), `reject`, `cancel`, `pickup` (exige `pago`), `registerReturn` + `penaltyFor` (pagamento `pago` → `pendente` + motivo na descrição), `PaymentService::changeStatus`; `RentalSeeder` passa a usar `recalculate` | `RentalLifecycleTest` (12 testes), resto do `PaymentServiceTest` | C3 — **pode começar já**, sobre a branch `feat/alugueres-regras` |
| **C5** | `feat/carrinho-cliente` | `CartController` (sessão `cart`; `index`, `add`, `remove`, `submit`), `AddToCartRequest`, `MyRentalsController` (lista, detalhe, cancelar com `abort_unless(isOwnedBy)`), `MyPaymentsController` (`belongsToUser`); views `cart/`, `rentals/`, `payments/` | `CartTest`, `MyRentalsTest` (9 testes, incluindo os 403) | C4; A2 (`role:cliente`, `profile.completed`); B5 para testar ponta a ponta |
| **C6** | `feat/admin-alugueres` | `Admin\RentalController` (listar com filtros estado/atrasados/utilizador, `show` com só os botões válidos, aprovar, rejeitar, levantamento, devolução, `edit`/`update` de datas via `updateDates`, `destroy` só rejeitado/cancelado); `Admin\PaymentController` (listar, ver, mudar estado); `ReturnRequest`, `PaymentStatusRequest` | `RentalManagementTest` (12 testes), `PaymentManagementTest` | C4; A2 |
| **C7** | `feat/api-alugueres` | API v1 `rentals` (GET próprios/todos, POST `{items:[…]}` → 201, ações `approve/reject/pickup/return/cancel`) e `payments` (GET, `PATCH status`); `RentalResource`, `PaymentResource` | `test_client_submits_rental_request`, `test_conflicting_request_returns_422_message`, `test_api_client_cannot_view_other_clients_rental`, `test_admin_approves_via_api`, `test_payment_status_update_via_api` | A5 |

**Prioridade:** C4 → C5 → C6 → C7. O C4 não precisa de nada novo dos colegas, por isso é o trabalho de
quarta à noite / quinta de manhã enquanto o A e o B juntam os modelos.

**Atenção antes do PR do C3:** a branch `feat/alugueres-regras` altera o `docs/ESTRUTURA_E_DIVISAO.md`
(retira a linha "Não usamos: Livewire…", a linha "Colaboração" e a secção "Para a defesa"). Confirmar com o
grupo se é intencional; senão, reverter esse ficheiro no PR.

---

## 5. Calendário

| Quando | A | B | C |
|---|---|---|---|
| **Qua 09 (noite)** | A1 pronto para PR | B1 pronto para PR | PR do `feat/contratos-alugueres`; começar C4 |
| **Qui 10 manhã** | Merge A1 → A2 (Auth0) | Merge B1 → B2 (seeders) | Merge C1–C3 (depois de A1, B1) → acabar C4 |
| **Qui 10 tarde** | A5 (base da API) → A3 (perfil) | B5 (catálogo) → B3 (CRUD catálogo) | C5 (carrinho, área do cliente) → C6 |
| **Qui 10 noite** | A6 (dashboard) → A4 | B4 (máquinas, fotos, manutenção) → B6 (API) | C6 → C7 (API) |
| **Sex 11 manhã** | A7 (README, segurança); integração | Ajudar nos testes / revisão | Ajudar nos testes / revisão |

## 6. Integração final (sexta de manhã, os 3 juntos)

1. Todas as branches na `main`; `php artisan test` → tudo verde (incluindo `tests/Feature/Contracts/`,
   que nesta altura já não saltam).
2. `php artisan migrate:fresh --seed` no MySQL, **duas vezes seguidas**, sem erros.
3. `npm run build` sem erros; `php artisan storage:link`.
4. Percurso manual com as contas demo:
   cliente → catálogo com filtro de datas → 2 máquinas no carrinho → submeter → "Os meus alugueres";
   admin → aprovar uma, rejeitar outra → pagamento `pago` → levantamento → devolução com atraso
   (penalização e pagamento volta a `pendente`) → dashboard.
5. Os 5 casos críticos (secção 8 do `CLAUDE.md`) testados à mão uma vez.
6. Medir o tempo de `/maquinas` com 200 máquinas (< 2 s) e registar no README (RNF03).
7. Gerar o PDF de entrega.

## 7. Definição de "feito" para cada tarefa

- Testes da tarefa escritos primeiro e a passar; `php artisan test` completo verde.
- Validação em Form Request, regras de negócio no Service, mensagens em pt-PT.
- Rotas e nomes iguais ao `CONTRATOS.md`; se mudar um contrato, mudar lá no mesmo PR e avisar o grupo.
- PR com descrição curta, revisto por outro elemento, Issue do quadro movido para *Feito*.
- O autor consegue explicar cada ficheiro da tarefa (é isso que conta na defesa).
