# AgroRent — Estrutura do projeto e divisão do trabalho

Plataforma web de **aluguer de máquinas agrícolas** (Projeto PW 2026/2027).
**Entrega 2: 11/12 · Defesa individual: 18/12.**

> Documento para os 3 elementos do grupo. Os requisitos completos estão em `docs/requisitos.txt` (RF01–RF21,
> RNF01–RNF07).

---

## 1. O que vamos construir (resumo)

- **Cliente:** vê o catálogo, filtra máquinas, junta várias ao carrinho (cada uma com as suas datas),
  submete o pedido, acompanha os alugueres e pagamentos, e cancela enquanto estiverem pendentes.
- **Administrador:** gere o catálogo (categorias, modelos, localizações, máquinas com fotos), as manutenções,
  os utilizadores, aprova/rejeita alugueres, regista levantamentos e devoluções, e muda o estado dos pagamentos.
- **Dashboard** para os dois papéis e **API REST** com CRUD dos recursos principais.

## 2. Tecnologias (iguais para todos)

| O quê | Escolha |
|---|---|
| Framework | **Laravel 12** (o PHP 8.2 do XAMPP não corre o Laravel 13) |
| Base de dados | **MySQL 8**, InnoDB, chaves estrangeiras, tudo por Migrations |
| Autenticação | **Auth0** (pacote `auth0/login` v7), para a web e para a API |
| Interface | Blade + **Bootstrap 5** (Vite), gráficos com Chart.js |
| Testes | PHPUnit (SQLite em memória) |
| Idioma | Interface e mensagens em **português (pt-PT)** |
| Colaboração | **GitHub** (repositório + Issues/Projects como quadro Kanban), 1 branch por funcionalidade, Pull Requests |

**Não usamos:** Livewire, Inertia, Filament ou SPA. Só controllers + Blade, para que cada um consiga
explicar o seu código na defesa.

## 3. Decisões já tomadas (não mudar sem falar com o grupo)

1. **Carrinho:** um pedido pode ter várias máquinas. Ao submeter cria-se **1 Payment + 1 Rental por máquina**,
   numa transação.
2. **Aprovação por máquina:** o admin aprova/rejeita cada Rental individualmente.
3. **Preço:** dias = `fim − início + 1` (inclusivo); `total_price = dias × preço diário`, fixado no momento do pedido.
4. **Penalização:** `preço diário × dias de atraso × 1,5`. `max_date_return = end_date`.
5. **Total do pagamento** = soma de `total_price + penalty_price` dos Rentals que não estão rejeitados/cancelados.
6. **"Primeiro paga, depois leva a máquina":**
   - o pagamento só passa a `pago` quando não há Rentals `pendente` nesse pagamento;
   - o levantamento (`aprovado → ativo`) exige pagamento `pago`;
   - `falhado` não muda os Rentals, só bloqueia o levantamento;
   - penalização num pagamento já `pago` → volta a `pendente`.
7. **Conflito de datas:** uma máquina não pode ser pedida/aprovada se houver um Rental `aprovado`/`ativo` ou uma
   manutenção que se sobreponha, ou se estiver `indisponivel`. Verifica-se ao submeter **e** ao aprovar.
8. **Auth0:** não guardamos palavras-passe. No primeiro login o utilizador completa o perfil (nome, morada,
   telefone, NIF). O admin e um cliente de demonstração são definidos no `.env` (`ADMIN_EMAIL`,
   `DEMO_CLIENT_EMAIL`).

### Estados (usar exatamente estes valores)

| Entidade | Valores |
|---|---|
| Máquina | `disponivel`, `manutencao`, `indisponivel` |
| Aluguer | `pendente` → `aprovado` → `ativo` → `devolvido`; ou `rejeitado` / `cancelado` |
| Pagamento | `pendente`, `pago`, `falhado`, `cancelado` (este último só automático) |
| Papel | `admin`, `cliente` |

## 4. Modelo de dados

Base no diagrama da Entrega 1, com estas correções: o `rentals` ganha **`payment_id`**; o `users` perde
`password` e ganha `auth0_id`; `adress` → `address`; colunas da `categories` em minúsculas.

```
roles (id, name, description)
users (id, role_id→roles, auth0_id, name, email, address, phone, nif)
categories (id, type, description)
equipment_models (id, category_id→categories, brand, model_name)
locations (id, name)
machines (id, equipment_model_id→equipment_models, location_id→locations, license_plate,
          status, image_paths[json], daily_price)
maintenance_logs (id, machine_id→machines, start_date, end_date, reason, cost)
payments (id, issue_date, total_amount, status, description)
rentals (id, machine_id→machines, user_id→users, payment_id→payments, created_at, start_date,
         end_date, max_date_return, actual_date_return, total_price, penalty_price, status)
```

## 5. Divisão do trabalho

O enunciado obriga a que **cada aluno implemente pelo menos um recurso completo: base de dados → interface
web → API (CRUD)**. Por isso dividimos **por áreas do diagrama**, e não por camadas (ninguém faz "só a API").

### Elemento A — Utilizadores, Autenticação e Dashboard *(pacote "Users")*

| Parte | Requisitos |
|---|---|
| Navbar por papel e componentes de formulário partilhados (o esqueleto inicial já existe) | RNF04 |
| Migrations/Models/Factories: `roles`, `users` | RNF07 |
| Auth0: login/logout, ligação ao utilizador local, completar perfil, middleware de papéis | RF01, RF02, RF03, RNF02 |
| Perfil do utilizador (ver/editar) e página "Token da API" | RF05 |
| CRUD de utilizadores pelo admin (com Auth0 Management API) | RF04 |
| Dashboard do admin e do cliente (Chart.js) | RF20 |
| **API:** `users` (CRUD) + configuração geral da API (autenticação, erros em JSON) | RF21 |
| README (instalação, configuração do Auth0, contas demo) + segurança (HTTPS, CSRF, XSS) | RNF01 |

### Elemento B — Inventário *(pacote "Inventory")*

| Parte | Requisitos |
|---|---|
| Migrations/Models/Factories/Seeders: `categories`, `equipment_models`, `locations`, `machines`, `maintenance_logs` (+ ~200 máquinas de teste) | RNF03, RNF07 |
| CRUD admin de Categorias, Modelos, Localizações | RF06 |
| CRUD admin de Máquinas com várias fotografias; mudança manual de estado | RF07, RF18 |
| Manutenções: registo, histórico por máquina, bloqueio de alugueres nesse período | RF19 |
| Catálogo público com pesquisa, filtros e paginação; página de detalhe da máquina | RF08, RF09 |
| **API:** `categories`, `equipment-models`, `locations`, `machines`, `maintenance-logs` (CRUD) | RF21 |

### Elemento C — Alugueres e Pagamentos *(pacote "Rental System")*

| Parte | Requisitos |
|---|---|
| Migrations/Models/Factories/Seeders: `payments`, `rentals` (alugueres e pagamentos em todos os estados) | RNF05, RNF07 |
| Serviços com as regras de negócio: disponibilidade, preço, penalização, ciclo de vida, total do pagamento | RF11, RF12, RF14, RF16 |
| Carrinho e submissão do pedido (transação) | RF10 |
| Área do cliente: os meus alugueres (cancelar), os meus pagamentos | RF13, RF15 |
| Área do admin: aprovar/rejeitar, levantamento, devolução, estado dos pagamentos | RF13, RF14, RF17 |
| **API:** `rentals`, `payments` (CRUD + ações aprovar/rejeitar/levantar/devolver/cancelar) | RF21 |

> A carga é parecida: o A tem a parte mais "técnica" (Auth0) e o dashboard, o B tem mais ecrãs CRUD,
> o C tem a lógica de negócio mais complexa. Se alguém acabar antes, ajuda nos testes de outro elemento.

### Pontos de contacto entre elementos

| Quem precisa | De quê | De quem |
|---|---|---|
| Todos | layout, middleware `role:admin`, `User` com `isAdmin()` | A (no 1.º dia) |
| C | `Machine`, `MaintenanceLog` e o scope `availableBetween` | B ↔ C (o C escreve o `AvailabilityService`; o B usa-o no filtro por datas do catálogo e nas manutenções) |
| A (dashboard) | contagens de máquinas, alugueres e receita | B e C (só precisam de ter os models prontos) |
| B (detalhe da máquina) | botão "Adicionar ao carrinho" → rota `cart.add` | C |

## 6. Calendário até à entrega

| Dia | A | B | C |
|---|---|---|---|
| **Seg 7** | Projeto Laravel + GitHub + layout; migrations `roles`/`users` | Migrations e models do inventário | Migrations e models de `payments`/`rentals` |
| **Ter 8** | Auth0 + perfil + papéis | Seeders + CRUD de categorias/modelos/localizações | Serviços (disponibilidade, preço, carrinho) + testes |
| **Qua 9** | CRUD utilizadores + Management API | Máquinas + fotos + manutenções + catálogo público | Carrinho, área do cliente, gestão admin de alugueres e pagamentos |
| **Qui 10** | Dashboards + configuração da API + API `users` | API do inventário | API de alugueres e pagamentos |
| **Sex 11** | **Manhã:** integração, `migrate:fresh --seed`, todos os testes a passar, README, PDF de entrega → **entregar** | | |

**Ordem obrigatória no 1.º dia:** o esqueleto do projeto (Laravel 12, `.env.example` para MySQL, locale pt,
Bootstrap 5 + Chart.js via Vite, layout `layouts/app.blade.php`, `HomeController`, pastas MVC vazias) já está
no primeiro commit. Depois disso, **o A faz primeiro as migrations `roles`/`users`, o B as do inventário e só
então o C as de `payments`/`rentals`**, para que as datas das migrations fiquem pela ordem das chaves
estrangeiras (roles/users → inventário → payments/rentals).

## 7. Regras de trabalho no GitHub

- `main` está sempre a funcionar. Cada um trabalha em branches `feat/<area>-<coisa>` (ex.: `feat/inventario-maquinas`).
- Pull Request para a `main`, com **revisão de outro elemento** antes do merge.
- Um **Issue por tarefa**, no quadro (GitHub Projects): *A fazer → Em curso → Em revisão → Feito*, com o
  responsável atribuído. **É isto que prova a contribuição de cada um** (o enunciado obriga a usar uma
  ferramenta destas e a identificar a contribuição de cada elemento).
- Commits pequenos e com mensagens claras (`feat: CRUD de categorias`, `fix: validação do NIF`).
- Antes de cada PR: `php artisan test` a passar.

## 8. Convenções de código

- **Validação** sempre em Form Requests (`app/Http/Requests`), com mensagens em pt.
- **Regras de negócio** nos serviços (`app/Services`), nunca nas views nem espalhadas pelos controllers.
  Erros de regra de negócio com `BusinessRuleException` e uma mensagem em pt.
- **Autorização:** rotas de admin no grupo `admin.` com `role:admin`; quem é dono dos dados verifica-se no
  controller, como no projeto das aulas: `abort_unless($rental->isOwnedBy(Auth::user()), 403);`.
- **Porquê Services + Form Requests:** a web e a API fazem as mesmas operações; o controller web e o da API
  chamam o mesmo Service e usam o mesmo Request, sem copiar código (aula de *Software Reuse*).
- **Concorrência:** operações que podem disputar a mesma máquina usam `DB::transaction` + `lockForUpdate()`,
  como no `joinEvent` do projeto das aulas.
- Estilo das aulas: métodos `index/create/store/show/edit/update/destroy`, views com `@extends`/`@section`,
  comentários em português a explicar cada passo.
- **Rotas web em pt** (`/maquinas`, `/alugueres`, `/admin/categorias`…); **API** em `/api/v1/<recurso-em-ingles>`.
- Controllers de admin em `app/Http/Controllers/Admin`, da API em `app/Http/Controllers/Api/V1`, com respostas
  através de API Resources (`app/Http/Resources`).
- Dinheiro em `decimal(10,2)`, mostrado com `Format::money()` → `1 234,50 €`. Datas mostradas como `dd/mm/aaaa`.
- Cada um escreve os testes da sua área (`tests/Feature/...` e `tests/Unit/...`).

## 9. Estrutura de pastas (resumo)

```
agrorent/
├─ app/
│  ├─ Enums/            MachineStatus, RentalStatus, PaymentStatus
│  ├─ Models/           Role, User, Category, EquipmentModel, Location, Machine,
│  │                    MaintenanceLog, Payment, Rental
│  ├─ Services/         AvailabilityService, RentalService, PaymentService,
│  │                    MaintenanceService, DashboardStats
│  ├─ Auth0/            UserRepository, ManagementUserManager
│  └─ Http/
│     ├─ Controllers/   (web) + Admin/ + Api/V1/
│     ├─ Requests/      Form Requests
│     ├─ Resources/     API Resources
│     └─ Middleware/    EnsureRole, EnsureProfileCompleted
├─ database/            migrations, factories, seeders
├─ resources/views/     layouts, catalog, cart, rentals, payments, profile, dashboard, admin/...
├─ routes/              web.php, api.php
└─ tests/               Unit/, Feature/{Web,Admin,Api,Auth}/
```

## 10. Preparar a máquina de cada um

1. PHP 8.2 (XAMPP), Composer, Node 20+, MySQL 8 a correr.
2. `git clone …` → `composer install` → `npm install && npm run build`.
3. Copiar o `.env.example` para `.env` e pedir ao elemento A os valores do Auth0 (não fazer commit do `.env`!).
4. Criar a base de dados `agrorent` (utf8mb4) → `php artisan migrate:fresh --seed` → `php artisan storage:link`.
5. `php artisan serve` → http://localhost:8000

## 11. Para a defesa

Cada elemento tem de saber explicar, na sua área: as migrations e relações Eloquent, os controllers e as
Form Requests, as rotas e os middlewares/policies, os endpoints da API e os testes. Convém também que
todos percebam as **regras de negócio da secção 3**, porque atravessam o projeto inteiro.
