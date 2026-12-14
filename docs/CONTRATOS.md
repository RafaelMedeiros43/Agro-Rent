# AgroRent — Contratos entre as partes

> Nomes exatos que o código de uma parte usa da outra. Complementa o `ESTRUTURA_E_DIVISAO.md`
> (que tem as regras de negócio e o modelo de dados).
>
> **Regra:** todos seguem este ficheiro. Quem precisar de mudar um contrato muda-o **aqui e em todo o
> código que o usa, no mesmo Pull Request**, e avisa o grupo.
>
> Os testes em `tests/Feature/Contracts/` verificam os contratos. Enquanto uma parte ainda não existe,
> os testes dela **saltam** (*skipped*); quando existir, correm e têm de passar.
>
> **Atualizado a 14/12/2026:** o grupo trocou o Auth0 pelo **Laravel Breeze** (email + palavra-passe) e a
> API passou a usar o **Sanctum**; acrescentaram-se as categorias máquina/acessório, os filtros do catálogo
> e a variante "no dia" das mensagens de conflito.

---

## 1. Base de dados

| Tabela | Dono | Colunas (ver secção 4 do `ESTRUTURA_E_DIVISAO.md`) |
|---|---|---|
| `roles` | A | `id`, `name` (único: `admin`, `cliente`), `description` |
| `users` | A | `id`, `role_id`→`roles`, `name`, `email` (único), `email_verified_at` (nulo), `password` (hash bcrypt), `remember_token`, `address`, `phone`, `nif` (9 dígitos, único, nulo) |
| `categories` | B | `id`, `type`, `description`, `is_accessory` (bool: `true` = acessório/alfaia, `false` = máquina) |
| `equipment_models` | B | `id`, `category_id`→`categories`, `brand`, `model_name` |
| `locations` | B | `id`, `name` |
| `machines` | B | `id`, `equipment_model_id`, `location_id`, `license_plate` (única), `status`, `image_paths` (json), `daily_price` `decimal(10,2)` |
| `maintenance_logs` | B | `id`, `machine_id` (FK `cascadeOnDelete`), `start_date`, `end_date` (`date`), `reason`, `cost` `decimal(10,2)` |
| `payments` | C | `id`, `issue_date`, `total_amount` `decimal(10,2)`, `status`, `description` |
| `rentals` | C | `id`, `machine_id`, `user_id`, `payment_id`, `start_date`, `end_date`, `max_date_return`, `actual_date_return` (nulo), `total_price`, `penalty_price` (0), `status`, timestamps |

**Ordem das migrations (pela data no nome do ficheiro):**
- A (`roles`, `users`): `2026_12_08_000001…`
- B (inventário): `2026_12_09_000001…`
- C (`payments`, `rentals`): `2026_12_10_000001…`

As chaves estrangeiras ficam assim sempre criadas depois das tabelas a que apontam.

## 2. Enums (`app/Enums`, string, com `label()` em pt e `badge()` com a cor do Bootstrap)

| Enum | Dono | Cases → valores |
|---|---|---|
| `MachineStatus` | B | `Disponivel`→`disponivel`, `Manutencao`→`manutencao`, `Indisponivel`→`indisponivel` |
| `RentalStatus` | C | `Pendente`, `Aprovado`, `Rejeitado`, `Cancelado`, `Ativo`, `Devolvido` (valores em minúsculas) |
| `PaymentStatus` | C | `Pendente`, `Pago`, `Falhado`, `Cancelado` (valores em minúsculas) |

Papéis: constantes `Role::ADMIN = 'admin'`, `Role::CLIENTE = 'cliente'` (A).

## 3. Models (`app/Models`)

| Model | Dono | Métodos e casts que os outros usam |
|---|---|---|
| `User` | A | `role()`, `isAdmin(): bool`, `hasCompletedProfile(): bool`, `rentals()` *(acrescentado pelo C)* |
| `Machine` | B | casts `status => MachineStatus`, `image_paths => array`, `daily_price => decimal:2`; `equipmentModel()`, `location()`, `maintenanceLogs()`; accessors `display_name` (`"{marca} {modelo}"`) e `cover_image_url`; `rentals()` e `scopeAvailableBetween($q, $inicio, $fim)` *(acrescentados pelo C)* |
| `MaintenanceLog` | B | casts `start_date`, `end_date` => `date`; `machine()` |
| `Category`, `EquipmentModel`, `Location` | B | relações da secção 4 do `ESTRUTURA_E_DIVISAO.md` |
| `Rental` | C | casts das datas, `status => RentalStatus`, preços `decimal:2`; `machine()`, `user()`, `payment()`; `scopeBlocking` (`aprovado`/`ativo`); `isOwnedBy(User): bool` |
| `Payment` | C | casts `issue_date => date`, `status => PaymentStatus`; `rentals()`; `belongsToUser(User): bool` |

## 4. Factories (usadas nos testes de todos)

| Chamada | Dono | O que garante |
|---|---|---|
| `User::factory()->admin()` / `->cliente()` | A | papel certo (cria o `Role` se faltar) e perfil completo |
| `User::factory()->incompleteProfile()` | A | sem `address`/`phone`/`nif` |
| `Machine::factory()` | B | cria sozinha modelo, categoria e localização; aceita `['daily_price' => 100]` |
| `Machine::factory()->status(MachineStatus $s)` | B | estado da máquina |
| `MaintenanceLog::factory()->for($machine)` | B | aceita `start_date`/`end_date` |
| `Rental::factory()->for($machine)->status(RentalStatus $s)->between('2027-01-10', '2027-01-12')` | C | calcula `max_date_return` e `total_price` |
| `Payment::factory()` | C | pagamento `pendente` |

**Seeders**, por esta ordem no `DatabaseSeeder`: `RoleSeeder`, `UserSeeder` (A) → `CatalogSeeder`,
`MachineSeeder` (B) → `RentalSeeder` (C).

## 5. Serviços e exceções

| O quê | Dono | Assinatura |
|---|---|---|
| `BusinessRuleException` | C | `extends RuntimeException`; mensagem em pt para mostrar ao utilizador |
| `AvailabilityService::conflictFor` | C | `(Machine $m, CarbonInterface $inicio, CarbonInterface $fim, ?int $ignoreRentalId = null): ?string` — `null` se estiver livre; senão uma destas mensagens: "A máquina está indisponível.", "A máquina já está alugada entre d/m/Y e d/m/Y." / "… alugada no dia d/m/Y." (período de um só dia), "A máquina está em manutenção entre d/m/Y e d/m/Y." / "… em manutenção no dia d/m/Y." |
| `MaintenanceService::create` | B | `(Machine $m, array $data): MaintenanceLog`; recusa se `$m->rentals()->blocking()` se sobrepuser |
| `DashboardStats` | A | usa `Machine`, `Rental`, `Payment` (receita = soma de `total_amount` dos pagamentos `pago`) |

## 6. Middleware, guards e erros (A)

- Aliases em `bootstrap/app.php`: `role` (`role:admin`, `role:cliente` → 403) e `profile.completed`.
- Grupo de admin: `prefix('admin')->name('admin.')->middleware(['auth', 'profile.completed', 'role:admin'])`.
- Autenticação: **Laravel Breeze** na web (sessão, email + palavra-passe) e **Sanctum** na API (token Bearer).
- Testes: `actingAs($user)` na web e `Sanctum::actingAs($user)` na API. Factory e seeders usam a palavra-passe `password`.
- API (`api/*`): erros em JSON `{"message": …, "errors"?: …}`; `BusinessRuleException` → **422**.

## 7. Rotas web (nomes)

| Dono | Rotas |
|---|---|
| A | `home`, `login` (`/entrar`), `logout` (`/sair`), `register` (`/registar`), `password.request`, `password.email`, `password.reset`, `password.store`, `dashboard`, `profile.show`, `profile.edit`, `profile.update`, `profile.password`, `api-token.show`, `api-token.store`, `api-token.destroy`, `admin.users.*` |
| B | `catalog.index` (`/maquinas`), `catalog.show` (`/maquinas/{machine}`), `admin.categories.*`, `admin.locations.*`, `admin.equipment-models.*`, `admin.machines.*`, `admin.machines.status`, `admin.machines.maintenance.*` |
| C | `cart.index`, `cart.add`, `cart.remove`, `cart.submit`, `rentals.index`, `rentals.show`, `rentals.cancel`, `payments.index`, `payments.show`, `admin.rentals.*` (`approve`, `reject`, `pickup`, `return`, `edit`, `update`, `destroy`), `admin.payments.*` (`status`) |

- **Filtros do catálogo** (`catalog.index`, GET, validados pelo `CatalogFilterRequest` e partilhados com a API):
  `group` (`maquinas`|`acessorios`), `category_id`, `island` (ilha, ex. `São Miguel`), `location_id`, `brand`,
  `equipment_model_id`, `min_price`, `max_price`, `start_date` + `end_date` (as duas ou nenhuma), `sort` (`preco`|`preco_desc`).
- **Detalhe da máquina** (`catalog.show`): aceita `start_date` e `end_date` (mostra o total e se está livre) e `mes`
  (`AAAA-MM`, mês do calendário de disponibilidade).
- **Formulário "Adicionar ao carrinho"** (página `catalog.show`, B): `POST route('cart.add')` com
  `machine_id`, `start_date`, `end_date`; mostra `session('error')` e `@error(...)` desses campos.
- **Navbar** (layout, A): os links de cada parte usam `@if (Route::has('…'))`, para não dar erro antes do merge dessa parte.
- **Flash:** `session('success')` / `session('error')`, mostrados pelo `<x-flash/>`.

## 8. API REST (`/api/v1`, `auth:sanctum`, nomes `api.v1.*`)

| Dono | Recursos |
|---|---|
| A | `GET me` (utilizador do token), `users` (só admin) |
| B | `categories`, `equipment-models`, `locations`, `machines`, `maintenance-logs` |
| C | `rentals`, `payments`; ações `POST rentals/{rental}/{approve,reject,pickup,return,cancel}`, `PATCH payments/{payment}/status` |

Respostas através de API Resources: ids, enums como `value` + `label`, dinheiro como texto com 2 casas.
