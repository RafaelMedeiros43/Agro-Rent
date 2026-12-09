# AgroRent — Front-end (views e tema)

Tema em `resources/scss/app.scss` (Bootstrap 5 com as cores do campo), logótipo em `public/images/logo.svg`
(`<x-logo />`), favicon em `public/favicon.svg`.

| Cor | Hex | Uso |
|---|---|---|
| Verde-floresta | `#1f4d2b` | navbar, rodapé, títulos |
| Verde principal | `#2f7d32` | botões `btn-primary`, links |
| Verde-folha | `#4caf50` | `success`, destaques |
| Amarelo-trigo | `#f2b705` | `warning`, acentos (botão "Entrar", carrinho, passo atual) |
| Creme | `#f7f5ee` | fundo da página |

## Componentes partilhados (`resources/views/components`)

| Componente | Uso |
|---|---|
| `<x-logo />` | logótipo (folha + "AgroRent") |
| `<x-page-header title="…" subtitle="…">botões</x-page-header>` | cabeçalho de página |
| `<x-status-badge :status="$enum" />` | badge de qualquer enum com `label()`/`badge()` |
| `<x-empty-state icon="🚜" message="…" />` | listas vazias |
| `<x-stat-card label="…" :value="…" icon="…" variant="wheat" />` | números do dashboard |
| `<x-rental-steps :rental="$rental" />` | linha do tempo pendente → aprovado → ativo → devolvido |
| `<x-machine-card :machine="$m" />` | cartão do catálogo |
| `<x-form.input>`, `<x-form.select>`, `<x-form.textarea>` | campos com label e erro de validação |
| `<x-flash />` | mensagens `success`/`error` e erros de validação (já está no layout) |

A navbar mostra os links consoante o papel e **só se a rota existir** (`Route::has`), por isso cada parte
aparece sozinha quando é juntada à `main`.

## Mapa requisito → view

Cada view do A e do C tem no topo um comentário com as **variáveis que o controller tem de passar**.

| Requisito | View | Dono |
|---|---|---|
| RF01/RF02 login, logout, recuperar palavra-passe | Auth0 (botão "Entrar" e "Sair" na navbar) | A |
| RF03 completar perfil | `profile/complete` | A |
| RF04 utilizadores (admin) | `admin/users/{index,create,edit,show}` | A |
| RF05 perfil | `profile/{show,edit}`, `profile/api-token` | A |
| RF06 categorias, modelos, localizações | `admin/{categories,equipment-models,locations}/*` | B |
| RF07, RF18 máquinas, fotos, estado | `admin/machines/*` | B |
| RF08, RF09 catálogo e filtros | `catalog/{index,show}`, pesquisa rápida em `home` | B |
| RF10 carrinho | `cart/index` (+ formulário em `catalog/show`) | C |
| RF13 aprovar/rejeitar, cancelar | `admin/rentals/{index,show,edit}`, `rentals/{index,show}` | C |
| RF14 levantamento, devolução, penalização | `admin/rentals/show` | C |
| RF15, RF16 histórico e pagamentos do cliente | `rentals/*`, `payments/{index,show}` | C |
| RF17 estado dos pagamentos | `admin/payments/{index,show}` | C |
| RF19 manutenções | `admin/maintenance/*`, histórico em `admin/machines/show` | B |
| RF20 dashboards | `dashboard/{admin,cliente}` (Chart.js) | A |
| RNF04 interface responsiva | layout, tema, componentes | todos |
| Erros 403/404/419/500/503 | `errors/*` | todos |
