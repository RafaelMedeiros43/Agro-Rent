# CLAUDE.md — AgroRent

Plataforma web de **aluguer de máquinas agrícolas** (Projeto de Programação Web 2026/2027, grupo de 3).
**Entrega 2: 11/12/2026 · Defesa individual: 18/12/2026.**

Fontes de verdade: `docs/requisitos.txt` (RF01–RF21, RNF01–RNF07) e `docs/ESTRUTURA_E_DIVISAO.md`.
Se algo aqui contradisser esses ficheiros, parar e perguntar.

---

## 1. Regras de trabalho (obrigatórias)

1. **Nunca fazer `git commit`, `git push`, nem mexer no GitHub** (issues, PRs, branches remotas).
   A contribuição é avaliada por aluno. Quando um passo chegar a "commit": parar, listar os ficheiros
   alterados e sugerir a mensagem (`feat: …`, `fix: …`). O aluno faz o commit.
2. **Não pôr a pasta `superpowers` (planos/specs/handoff) no repositório.**
3. **Código simples e explicável na defesa.** Estilo do projeto das aulas: métodos
   `index/create/store/show/edit/update/destroy`, views com `@extends`/`@section`, comentários em português
   a explicar cada passo, pequenos métodos de ajuda nos models.
4. **Interface, mensagens flash, validação e comentários em português (pt-PT).**
5. **TDD:** escrever primeiro os testes da tarefa, ver falhar, implementar, ver passar.
   `php artisan test` tem de passar antes de dizer que uma tarefa está feita.
6. **Não usar:** Livewire, Inertia, Filament, Nova, SPA, Policies. Só controllers + Blade.

## 2. O utilizador é o Tomás — Elemento A (Utilizadores, autenticação, Dashboard, base da API)

> **Mudança (13/12/2026):** o grupo deixou o Auth0 (não há tenant). A autenticação passa a ser
> **Laravel Breeze (Blade)** com email + palavra-passe; a API usa **Sanctum** (Bearer token).

Pacote "Users". Outros elementos: **B** = Inventário e catálogo (B1–B4 já na `main`),
**C** = Alugueres e Pagamentos (já tem C1–C3 em branches `feat/alugueres-*`).
Não alterar código das áreas B/C sem avisar. O C acrescenta `User::rentals()` ao model `User` do A.
Plano completo de todos: `docs/PLANO_IMPLEMENTACAO.md`; nomes exatos entre partes: `docs/CONTRATOS.md`.

Todo o A é feito no branch **`feat/utilizadores`**, passo a passo (A1 → A7), com commits pequenos feitos pelo Tomás.
**No fim de cada passo, atualizar `docs/ELEMENTO_A.md`** (ficheiros, o que fazem, decisões e porquê, testes, commits)
e incluí-lo nos ficheiros do commit sugerido.

| # | O quê |
|---|---|
| A1 | Migrations `roles`, `users` e `password_reset_tokens` (`2026_12_08_…`; com `password`, `email_verified_at`, `address`, `phone`, `nif char(9)`, `role_id`); `Role` (`ADMIN`, `CLIENTE`), `User` (`role()`, `isAdmin()`, `hasCompletedProfile()`); `UserFactory` (`admin()`, `cliente()`, `incompleteProfile()`); `RoleSeeder`, `UserSeeder` |
| A2 | Laravel Breeze (Blade): login, registo (cria `cliente`), recuperar palavra-passe; middlewares `role` e `profile.completed` (RF01–RF03) |
| A3 | Perfil: completar, ver, editar; `profile.completed` passa a mandar para o perfil (RF05) |
| A4 | CRUD admin de utilizadores (RF04) |
| A5 | Base da API: `php artisan install:api` (Sanctum), `routes/api.php` (`v1`, `auth:sanctum`), erros JSON 401/403/404/422, API `users`, página "Token da API" (RF21) |
| A6 | Dashboard: `DashboardStats`, `DashboardController`, views admin (Chart.js) e cliente (RF20) |
| A7 | README, segurança (HTTPS, CSRF, XSS), `docs/api.http` (RNF01) |

Migrations do A com data `2026_12_08_…`: antes do inventário (B, `2026_12_09_…`) e de
`payments`/`rentals` (C, `2026_12_10_…`).

## 3. Stack e ambiente

- **Laravel 12** (PHP 8.2 do XAMPP não corre o 13), **MySQL 8** (InnoDB, FKs, tudo por migrations).
- **Laravel Breeze (Blade)** para a web (sessão, email + palavra-passe); **Sanctum** para a API (Bearer token).
- Blade + **Bootstrap 5** via Vite; **Chart.js** no dashboard.
- Testes: PHPUnit com SQLite `:memory:`; `actingAs($user)` na web e `Sanctum::actingAs($user)` na API.
  Os testes nunca acedem à rede. A factory e os seeders usam a palavra-passe `password`.
- Windows: correr `composer` na PowerShell (no Git Bash bloqueia no `unzip`). O serviço `MySQL80` tem de
  estar ligado para `php artisan serve` (sessões na BD).
- Comandos: `php artisan test`, `php artisan test --filter=Nome`, `php artisan migrate:fresh --seed`,
  `npm run build`, `php artisan serve`.

## 4. Regras de negócio (não mudar sem falar com o grupo)

- **Carrinho:** um pedido com várias máquinas (cada uma com as suas datas) cria **1 Payment + N Rentals**
  numa única transação. Qualquer item inválido → exceção, nada fica gravado.
- **Aprovação por máquina:** o admin aprova/rejeita cada Rental individualmente.
- **Dias** = `end_date − start_date + 1` (inclusivo). `total_price = dias × daily_price`, **fixado no pedido**.
- `max_date_return = end_date`. Início no passado ou fim < início → recusado.
- **Penalização** = `daily_price × dias_de_atraso × 1,5`, com `dias_de_atraso = actual_date_return − max_date_return` (só se > 0).
- **Total do pagamento** = Σ(`total_price + penalty_price`) dos Rentals **não** `rejeitado`/`cancelado`.
  Recalcular sempre que um Rental muda de estado ou recebe penalização (`PaymentService::recalculate`).
- **"Primeiro paga, depois leva a máquina":**
  - pagamento só passa a `pago` quando nenhum Rental dele está `pendente`;
  - levantamento (`aprovado → ativo`) exige pagamento `pago`;
  - `falhado` não altera Rentals, só bloqueia o levantamento;
  - penalização num pagamento `pago` → volta a `pendente` e acrescenta o motivo à `description`;
  - todos os Rentals rejeitados/cancelados → pagamento `cancelado` (só automático, nunca manual).
- **Conflito de datas:** intervalo `[s, e]` da máquina M é inválido se existir Rental de M em
  `aprovado`/`ativo` com `start_date ≤ e AND end_date ≥ s`, ou manutenção sobreposta, ou M `indisponivel`.
  Verificar **ao submeter E ao aprovar**. Rentals `pendente` não bloqueiam. Intervalos adjacentes não
  conflituam. Uma só regra, num só sítio: `AvailabilityService::conflictFor` (+ `scopeAvailableBetween` em SQL).
- **Concorrência:** `submitCart` e `approve` fazem `lockForUpdate()` nas linhas de `machines` envolvidas
  antes de verificar conflitos, dentro de `DB::transaction`.
- Toda a escrita que toca várias tabelas corre em `DB::transaction`.

### Estados (usar exatamente estes valores)

| Entidade | Valores |
|---|---|
| Máquina | `disponivel`, `manutencao`, `indisponivel` |
| Aluguer | `pendente` → `aprovado` → `ativo` → `devolvido`; ou `rejeitado` / `cancelado` |
| Pagamento | `pendente`, `pago`, `falhado`, `cancelado` |
| Papel | `admin`, `cliente` |

Enums PHP *string-backed* com `label(): string` (pt, ex. `Pendente`, `Em manutenção`) e
`badge(): string` (cor Bootstrap), com cast nos models.

Ciclo do aluguer: `pendente --aprovar--> aprovado --levantamento--> ativo --devolução--> devolvido`;
`pendente --rejeitar (admin)--> rejeitado`; `pendente --cancelar (cliente)--> cancelado`.

## 5. Modelo de dados

```
roles (id, name unique, description)
users (id, role_id→roles, name, email unique, email_verified_at null, password, address, phone, nif char(9) unique null)
categories (id, type, description)
equipment_models (id, category_id→categories, brand, model_name)
locations (id, name)
machines (id, equipment_model_id, location_id, license_plate unique, status, image_paths json, daily_price decimal(10,2))
maintenance_logs (id, machine_id, start_date, end_date, reason, cost decimal(10,2))
payments (id, issue_date, total_amount decimal(10,2), status, description)
rentals (id, machine_id, user_id, payment_id, created_at, start_date, end_date, max_date_return,
         actual_date_return null, total_price, penalty_price default 0, status)
```

- FKs `constrained()->restrictOnDelete()`, exceto `maintenance_logs.machine_id` (`cascadeOnDelete`).
- `rentals`: índice `(machine_id, start_date, end_date)` e em `status`.
- `Rental`: `machine()`, `user()`, `payment()`, `scopeBlocking()` (= `aprovado|ativo`), `isOwnedBy(User)`.
- `Payment`: `rentals()`, `belongsToUser(User)`.

## 6. Interfaces combinadas com o grupo

Do B (usadas por A e C):

```php
MachineStatus::Disponivel|Manutencao|Indisponivel   // label(), badge()
Machine: equipmentModel(), location(), maintenanceLogs(); casts status/image_paths/daily_price;
         accessors display_name ("{brand} {model_name}"), cover_image_url (1.ª foto ou placeholder da categoria)
Machine::factory()->status(MachineStatus $s); MaintenanceLog::factory()->for($machine)
MaintenanceService::create(Machine $m, array $data): MaintenanceLog
//   recusa sobreposição com $m->rentals()->blocking(): "Existe um aluguer aprovado/ativo nesse período."
// Rotas: catalog.index, catalog.show, admin.categories.*, admin.locations.*, admin.equipment-models.*,
//        admin.machines.*, admin.machines.status, admin.machines.maintenance.*
```

Do C (usadas pelo B):

```php
// app/Exceptions/BusinessRuleException.php — extends \RuntimeException, mensagem em pt para o utilizador
AvailabilityService::conflictFor(Machine $m, CarbonInterface $start, CarbonInterface $end, ?int $ignoreRentalId = null): ?string
//   "A máquina está indisponível." | "A máquina já está alugada entre d/m/Y e d/m/Y." | "A máquina está em manutenção entre d/m/Y e d/m/Y."
Machine::scopeAvailableBetween(Builder $q, CarbonInterface $s, CarbonInterface $e)

RentalService::days($s, $e): int
RentalService::priceFor(Machine $m, $s, $e): string            // string com 2 casas decimais
RentalService::submitCart(User $u, array $items): Payment      // items: [{machine_id, start_date, end_date}]
                                                               // carrinho vazio → "O carrinho está vazio."
RentalService::approve(Rental $r): void                        // só de pendente; volta a correr conflictFor (ignora o próprio)
RentalService::reject(Rental $r): void                         // só de pendente; recalcula pagamento
RentalService::cancel(Rental $r): void                         // só de pendente; dono verificado no controller
RentalService::pickup(Rental $r): void                         // só de aprovado e pagamento pago
                                                               //   senão "O pagamento tem de estar pago antes do levantamento."
RentalService::registerReturn(Rental $r, CarbonInterface $on): void   // só de ativo; $on ≥ start_date
RentalService::penaltyFor(Rental $r, CarbonInterface $on): string
RentalService::updateDates(Rental $r, $s, $e): void            // admin, só pendente; revalida e recalcula

PaymentService::recalculate(Payment $p): void
PaymentService::changeStatus(Payment $p, PaymentStatus $to): void
//   pago com Rentals pendentes → "Ainda há alugueres por decidir neste pagamento."; cancelado manual recusado
```

O `MaintenanceService` é do B mas usa `AvailabilityService`/`Rental::blocking()` do C.
O A usa `Rental`/`Payment` no dashboard. O detalhe da máquina (B) faz POST para `cart.add` (C).

## 7. Convenções de código

- **Validação** sempre em Form Requests (`app/Http/Requests`, admin em `Requests/Admin`), mensagens em pt.
- **Regras de negócio** só nos Services (`app/Services`), nunca em views nem espalhadas pelos controllers.
  Controllers web e API chamam o **mesmo** Service e usam o **mesmo** Form Request.
- Erros de regra de negócio: lançar `BusinessRuleException`; na web → `back()->with('error', $e->getMessage())`;
  na API → 422 `{"message": ...}`.
- **Autorização:** rotas admin no grupo `prefix('admin')->name('admin.')->middleware(['auth','profile.completed','role:admin'])`.
  Dono verificado no controller: `abort_unless($rental->isOwnedBy(Auth::user()), 403);`
  (`$payment->belongsToUser(...)` para pagamentos). Sem Policies.
- **Rotas web em pt** (`/carrinho`, `/alugueres`, `/pagamentos`, `/admin/alugueres`…), nomes em inglês
  (`cart.add`, `rentals.cancel`, `admin.rentals.approve`…). **API** em `/api/v1/<recurso-em-ingles>`.
- Controllers admin em `app/Http/Controllers/Admin`, API em `app/Http/Controllers/Api/V1`, respostas da API
  via API Resources (`app/Http/Resources`): ids, enum `value` + `label`, dinheiro como string com 2 casas,
  relações com `whenLoaded`.
- Dinheiro em `decimal(10,2)`, mostrado com `App\Support\Format::money()` → `1 234,50 €`.
  Datas guardadas `Y-m-d`, mostradas `d/m/Y` com `Format::date()`.
- Sem SQL cru com input do utilizador; escape Blade `{{ }}`; `@csrf` em todos os formulários.
- Cada um escreve os testes da sua área: `tests/Unit/Services/...`, `tests/Feature/{Web,Admin,Api}/...`.
  Nos testes de serviços, fixar o tempo com `$this->travelTo('2027-01-01')`.

## 8. Casos críticos a testar (Review Focus)

1. Dois clientes pedem a mesma máquina em datas sobrepostas; o admin aprova um → aprovar o outro falha
   com mensagem pt clara.
2. Manutenção registada depois do pedido e antes da aprovação → aprovação recusada.
3. Carrinho com a mesma máquina duas vezes em datas sobrepostas → submissão toda recusada, nada gravado.
4. Cliente abre/cancela aluguer ou pagamento de outro cliente mudando o id na URL ou na API → 403.
5. Apagar registos com dependentes → mensagem de erro pt, nunca um 500.

## 9. Seeders

`migrate:fresh --seed` tem de funcionar offline e repetir-se sem erros. Contas demo com palavra-passe `password`.
`.env`: `ADMIN_EMAIL` (admin) e `DEMO_CLIENT_EMAIL` (cliente demo com alugueres `pendente`, `aprovado`,
`ativo`, `devolvido`). Alugueres por máquina em janelas **sem sobreposição**, relativas a `today()`,
todos os estados, ≥3 atrasados (`ativo` com `max_date_return < today`), ≥2 `devolvido` com penalização;
totais dos pagamentos calculados com `PaymentService::recalculate`.
