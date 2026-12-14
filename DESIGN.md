---
name: AgroRent
description: Aluguer ao dia de máquinas agrícolas nos Açores. A máquina certa, no dia certo.
colors:
  forest: "#1f4d2b"
  field-green: "#2f7d32"
  leaf: "#4caf50"
  sprout: "#e8f3e4"
  wheat: "#f2b705"
  straw: "#fff4cc"
  soil: "#6b4f2a"
  cream: "#f7f5ee"
  ink: "#22301f"
  sky-info: "#3a8fb7"
  danger-red: "#c0392b"
  muted-gray: "#6c757d"
  white: "#ffffff"
typography:
  display:
    fontFamily: "system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "3.5rem"
    fontWeight: 700
    lineHeight: 1.2
    letterSpacing: "-0.02em"
  headline:
    fontFamily: "system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 700
    lineHeight: 1.2
  title:
    fontFamily: "system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "1rem"
    fontWeight: 700
    lineHeight: 1.2
  body:
    fontFamily: "system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "0.8rem"
    fontWeight: 700
    lineHeight: 1.5
    letterSpacing: "0.03em"
  stat:
    fontFamily: "system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "1.9rem"
    fontWeight: 800
    lineHeight: 1.1
  badge:
    fontFamily: "system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 700
    lineHeight: 1
  logo:
    fontFamily: "system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif"
    fontSize: "1.35rem"
    fontWeight: 800
    letterSpacing: "-0.02em"
rounded:
  sm: "0.4rem"
  md: "0.6rem"
  lg: "0.9rem"
  pill: "50rem"
spacing:
  xs: "0.25rem"
  sm: "0.5rem"
  md: "1rem"
  lg: "1.5rem"
  xl: "3rem"
components:
  button-primary:
    backgroundColor: "{colors.field-green}"
    textColor: "{colors.white}"
    rounded: "{rounded.md}"
    padding: "0.375rem 0.75rem"
  button-accent:
    backgroundColor: "{colors.wheat}"
    textColor: "{colors.forest}"
    rounded: "{rounded.md}"
    padding: "0.375rem 0.75rem"
  navbar:
    backgroundColor: "{colors.forest}"
    textColor: "{colors.white}"
  footer:
    backgroundColor: "{colors.forest}"
    textColor: "{colors.white}"
  card:
    backgroundColor: "{colors.white}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
  card-header:
    backgroundColor: "{colors.sprout}"
    textColor: "{colors.forest}"
    typography: "{typography.title}"
  stat-card:
    backgroundColor: "{colors.white}"
    textColor: "{colors.forest}"
    typography: "{typography.stat}"
  step-current:
    backgroundColor: "{colors.wheat}"
    textColor: "{colors.forest}"
    rounded: "{rounded.md}"
    padding: "0.5rem"
  step-done:
    backgroundColor: "{colors.sprout}"
    textColor: "{colors.field-green}"
    rounded: "{rounded.md}"
    padding: "0.5rem"
  cart-count:
    backgroundColor: "{colors.wheat}"
    textColor: "{colors.forest}"
    rounded: "{rounded.pill}"
---

# Design System: AgroRent

## Overview

**Creative North Star: "A Cooperativa Agrícola"**

O AgroRent deve sentir-se como o balcão da cooperativa da ilha: um sítio conhecido, de confiança, onde se é
atendido sem pressa e se sai com o que se veio buscar. O verde do campo dá a base e a autoridade. O amarelo do
trigo aponta o caminho: o botão "Entrar", o número do carrinho, o passo atual do aluguer, a seta que convida a
avançar. O creme do fundo tira ao ecrã a frieza do branco puro e lembra papel, não vidro.

A interface é robusta e amigável. Os cantos são arredondados mas firmes, as sombras são tingidas de verde e quase
impercetíveis, e os cartões sobem um pouco quando se lhes toca, como uma ferramenta que se levanta da bancada. Tudo
assenta no Bootstrap 5 sem o esconder: o cliente reconhece botões, formulários e menus porque são os de sempre,
apenas vestidos com as cores do campo.

O AgroRent **não** é uma startup tecnológica: nada de gradientes roxos nem fundos escuros com brilhos. **Não** é
uma loja de descontos: nada de vermelhos berrantes, "PROMO" nem urgência fabricada. E **não** é um portal do
Estado: nada de cinzento burocrático nem blocos de texto miúdo.

**Key Characteristics:**
- Verde-floresta como estrutura (navbar, rodapé, títulos), verde do campo como ação, amarelo-trigo como acento raro.
- Fundo creme quente; cartões brancos por cima.
- Fonte do sistema, títulos a 700, números de destaque a 800.
- Cantos de 0,6rem; sombras verdes suaves; cartões que sobem 3px ao passar o rato.
- Ícones SVG de traço (`<x-icon>`), todos com o mesmo traço e na cor do texto. Sem emojis.

## Colors

Uma paleta de campo: verdes profundos e frescos, um amarelo de trigo maduro e um castanho de terra, sobre creme.

### Primary
- **Verde-floresta** (#1f4d2b): estrutura e autoridade. Navbar (em gradiente para o verde do campo), rodapé,
  títulos, valores dos cartões de números, texto sobre amarelo.
- **Verde do campo** (#2f7d32): a cor da ação. `btn-primary`, links, página ativa da paginação, separador ativo
  do catálogo, caixas de verificação marcadas.
- **Verde-folha** (#4caf50): sucesso e destaque discreto. Estado "Disponível", anel de foco (a 35%), linha
  inferior dos números da página inicial.

### Secondary
- **Amarelo-trigo** (#f2b705): o acento. Botão "Entrar", contador do carrinho, passo atual do aluguer, risca de
  4px por baixo da navbar e por cima do rodapé, setas das categorias, estado "Em manutenção".
- **Palha** (#fff4cc): fundo dos ícones de vantagens.

### Neutral
- **Creme** (#f7f5ee): fundo de todas as páginas.
- **Rebento** (#e8f3e4): fundos de secção (`.section-sprout`, "Como funciona"), cabeçalhos de cartões e de
  tabelas, passos concluídos, acordeão aberto.
- **Tinta** (#22301f): texto corrido. Um quase-preto esverdeado, nunca preto puro.
- **Terra** (#6b4f2a): texto secundário quente. Subtítulos de página, rótulos dos números, "/ dia" no preço,
  estados vazios.
- Cores de sistema mantidas do Bootstrap: **Azul-céu** (#3a8fb7) para `info`, **Vermelho** (#c0392b) para
  `danger` (estado "Indisponível", erros, "Sair"), **Cinzento** (#6c757d) para `secondary` e passos por fazer.

### Named Rules

**The Trigo Raro Rule.** O amarelo-trigo marca no máximo uma ou duas coisas por ecrã: o próximo passo ou o
número que importa. Se tudo é amarelo, nada se destaca.

**The Texto Sobre Trigo Rule.** Sobre amarelo-trigo o texto é sempre verde-floresta (#1f4d2b), nunca branco.
Isto vale também para `btn-warning`.

**The Folha Não É Texto Rule.** O verde-folha (#4caf50) serve para fundos e destaques, nunca para texto sobre
fundo claro.

## Typography

**Display / Body Fonts:** a fonte do sistema (`system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue",
Arial, sans-serif`). Carrega instantaneamente, mesmo com rede fraca, e é a letra que cada pessoa já lê todos os
dias no seu telemóvel ou computador.

### Hierarchy
- **Display** (700, 3,5rem / `display-4`, entrelinha 1,2, espaçamento -0,02em): só o título do destaque da
  página inicial, em branco com uma sombra leve.
- **Headline** (700, 1,75rem / `h3`): título de cada página, no `<x-page-header>`.
- **Title** (700, 1rem): cabeçalhos de cartões. No cartão do catálogo o título é um `h3` (os resultados são o
  `h2`): a categoria a 800 e 1,15rem, e por baixo a marca e o modelo a 600 e 1rem.
- **Body** (400, 1rem, entrelinha 1,5): texto corrido e formulários.
- **Label** (700, 0,8rem, maiúsculas, espaçamento 0,03em): cabeçalhos de tabelas, rótulos dos números,
  cabeçalhos dos menus e títulos do rodapé (0,06em).
- **Stat** (800, 1,9rem, entrelinha 1,1): valores dos cartões de números; 2rem na página inicial.
- **Preço** (800, `.price-tag`): o preço diário em verde-floresta, com "/ dia" em terra a 400.

**The Botão Firme Rule.** Os botões usam peso 600: o texto de uma ação lê-se como uma ação.

## Layout

- Grelha e contentor do Bootstrap 5 (`.container`), com os pontos de quebra padrão: 576, 768, 992, 1200 e
  1400px. A barra de topo só aparece a partir de 768px; o menu colapsa abaixo de 992px.
- Espaçamento na escala do Bootstrap (0,25 · 0,5 · 1 · 1,5 · 3rem). Os cabeçalhos de página têm 1,5rem por baixo.
- Catálogo sem coluna lateral: caixa de pesquisa a toda a largura e, por baixo, a grelha de cartões de altura igual
  (`h-100`), com 1 coluna no telemóvel, 2 a partir de 576px, 3 a partir de 992px e 4 a partir de 1200px.
- A pesquisa da página inicial sobrepõe-se ao fim do destaque (margem de -3rem) para ligar a promessa à ação.
- A navbar fica fixa no topo (`sticky-top`) e o rodapé é empurrado para o fundo (`min-vh-100` + flex).

## Elevation & Depth

Profundidade suave e tingida de verde: as sombras usam sempre o verde-floresta com pouca opacidade, nunca preto
puro (exceto os menus suspensos). Há poucos níveis e cada um tem um papel.

**Shadow Vocabulary**
- **Repouso** (`0 .125rem .5rem rgba(31,77,43,.06)`): todos os `.card`, números e passos da página inicial.
- **Elevado ao passar o rato** (`0 .75rem 1.5rem rgba(31,77,43,.12)`, com `translateY(-3px)`): cartões de máquinas
  e mosaicos de categorias (0,15 no mosaico).
- **Mosaico de categoria** (`0 .25rem 1rem rgba(31,77,43,.12)`): mosaicos com imagem da página inicial.
- **Flutuante** (`0 1rem 2.5rem rgba(31,77,43,.2)`): só a caixa de pesquisa sobre o destaque.
- **Menu** (`0 .5rem 1.5rem rgba(0,0,0,.15)`): menus suspensos da navbar.

**The Sombra Verde Rule.** Uma sombra nova usa `rgba($agro-forest, …)` e reutiliza um dos níveis acima.

## Shapes

- Cantos arredondados e firmes: 0,6rem (padrão), 0,9rem (cartões grandes, destaque, mosaicos), 0,4rem (pequeno).
- Círculos para marcadores (números dos passos, ícones de vantagens, setas das categorias) e pílula para o
  contador do carrinho.
- **Riscas de trigo:** uma risca amarela de 4–5px marca as fronteiras importantes (debaixo da navbar, por cima do
  rodapé, no topo da caixa de pesquisa da página inicial). Uma borda esquerda de 5px dá a cor de cada cartão de números.
- **Campos lavrados:** riscas diagonais translúcidas (`repeating-linear-gradient`) nos destaques e na faixa de
  chamada à ação.
- As imagens são cortadas com `object-fit: cover` dentro do cartão, sem cantos próprios.

## Components

### Buttons
Firmes e claros. Os botões do Bootstrap com peso 600 e cantos de 0,6rem.
- **Principal** (`btn-primary`): verde do campo com texto branco. É a ação normal: "Ver detalhes", "Pesquisar",
  "Guardar".
- **Acento** (`btn-warning`): amarelo-trigo com texto verde-floresta. Para a ação que leva para dentro: "Entrar",
  "Ver máquinas".
- **Contorno claro** (`btn-outline-light`): a ação secundária sobre fundos verdes ("Registar", "Ver acessórios").
- **Foco:** anel verde-folha a 35%. Desativado: o padrão do Bootstrap.

### Navigation
Uma faixa de campo: gradiente horizontal do verde-floresta para o verde do campo, com uma risca amarela de 4px por
baixo. Links a branco 85%; ao passar o rato e na página ativa ficam amarelo-trigo, e o ativo ganha um sublinhado
amarelo de 2px. Os links centrais (Catálogo, Como funciona) são maiores (1,05rem, 600); Máquinas e Acessórios não estão
no menu, são separadores dentro do catálogo (ver Type Tabs). Por cima, uma
barra fina mais escura com informação de contacto (só em ecrãs médios ou maiores).

### Cards
Cartão branco, cantos de 0,6rem, borda verde a 8% e sombra de repouso. O cabeçalho é rebento com texto
verde-floresta a 700.

### Machine Card (componente-assinatura)
A unidade do catálogo, toda clicável (o título `h3` é o link, com `stretched-link`). Fotografia real a 160px;
sem fotografia, a ilustração da categoria fica num mosaico baixo de 96px (`.machine-card__img--tile`), para não
gastar espaço. O badge de estado só aparece quando a máquina não está "Disponível" e não há datas escolhidas.
Por baixo: primeiro o que é, a categoria ("Tratores", verde-floresta, 800, 1,15rem), depois a marca e o modelo
("John Deere 6R 150", 600, 1rem, tinta), a localização com a ilha ("Ponta Delgada (São Miguel)", com ícone de
pino) em terra, preço diário (`.price-tag`) e, quando há datas, o total ("5 dias: 282,75 €"). Fecha com a pista "Ver
detalhes →" em verde do campo. Sobe 3px ao passar o rato; com o foco do teclado ganha um anel verde. A
matrícula não aparece no cartão (só no detalhe).

### Imagens de exemplo (sem fotografia)
Fundo rebento (#e8f3e4), uma faixa de chão um pouco mais escura e a silhueta da categoria no traço dos ícones,
em verde do campo. Sem texto (o nome já está no cartão) e com `alt=""`, porque são decorativas.

### Search Box ("Quando e onde precisa?")
A pergunta principal do catálogo, num cartão branco a toda a largura: a pergunta (`legend`), a instrução em texto
normal (1rem, tinta, `.catalog-search__hint`) e uma linha com De, Até, Ilha e "Pesquisar" (o único botão
principal do formulário; um rótulo vazio alinha-o com os campos e a linha usa `align-items-start`, para uma
mensagem de erro não desalinhar os rótulos). Campos com erro têm `is-invalid`, `aria-invalid="true"` e
`aria-describedby` para a mensagem.
- **Mais filtros** (`.catalog-search__more`): botão com ar de link (ícone de filtro, 600, 2,75rem de altura) por
  baixo dos campos, com o número de filtros em uso ("Mais filtros (2)").
- **Painel** (`.catalog-search__panel`, `collapse` do Bootstrap): dentro da mesma caixa, separado por uma linha
  fina, numa linha de campos: Localidade, Marca, Modelo (só depois de escolher a marca), "Mínimo (€/dia)" e
  "Máximo (€/dia)" (não "Até", para não confundir com a data), e um "Pesquisar" de contorno com o mesmo nome.
  Fechado por omissão; abre sozinho quando algum destes filtros está em uso ou tem erro.
- **Ordenar** fica na barra dos resultados e muda a lista logo ao escolher (`.js-autosubmit`); o botão
  "Ordenar" só existe dentro de `<noscript>`.

### Type Tabs / Subcategory Tabs
Por baixo do título do catálogo e antes da caixa de pesquisa (sempre visíveis, sem abrir "Mais filtros").
- **Type Tabs** (`.catalog-types`): "Tudo", "Máquinas" (ícone trator) e "Acessórios" (ícone chave), em pílulas
  brancas de 3rem de altura, 1,05rem a 600, texto verde-floresta. O separador ativo fica verde do campo cheio com
  texto branco. No telemóvel os três dividem a largura toda.
- **Subcategory Tabs** (`.catalog-subtypes`): só aparecem com um tipo escolhido. "Todas" e uma pílula por
  subcategoria (ex.: Máquinas → Tratores), com 2,75rem de altura. A ativa fica rebento com borda verde de 2px.
- São links normais (GET, sem JavaScript) com `aria-current="page"` no ativo; mantêm as datas e os outros filtros,
  mas mudar de tipo tira a subcategoria. Por isso o tipo e a subcategoria não aparecem nos Filter Chips.

### Filter Chips
Os filtros em uso aparecem por cima dos resultados como etiquetas em pílula (rebento, texto verde-floresta 600,
2,75rem de altura) com um × para tirar cada um. Com 0 resultados, as etiquetas e o "Ordenar" desaparecem e os
filtros aparecem só no estado vazio, como botões "Tirar «…» — N resultados", do que dá mais resultados para o que
dá menos. Os links do catálogo (subcategorias, etiquetas, páginas, estado vazio) acabam em `#resultados`; só os
Type Tabs ficam no topo da página.

### Pagination
"Primeira", "Anterior", "Seguinte" e "Última" como botões de contorno com 2,75rem de altura, e "Página x de y" ao
centro em terra. No telemóvel, "Página x de y" fica numa linha por cima e os quatro botões em duas linhas de dois.

### Booking Calendar (componente-assinatura)
No cartão "Pedir esta máquina": um mês de cada vez (começa no atual, com setas para o anterior e o seguinte), semanas a começar à
segunda. Cada dia é um botão de 2,75rem: livre em branco com texto verde-floresta; ocupado em cinzento (#e9ecef)
e riscado, desativado; passado só com o número apagado; escolhido em verde do campo com texto branco
(`aria-pressed="true"`). Cada botão diz o estado no `aria-label` ("11 de janeiro, ocupado"). Dois toques
preenchem "De" e "Até" e mostram o preço; um intervalo que atravesse um dia ocupado é recusado com uma mensagem.
Os campos de data continuam por baixo (sem JavaScript também funciona).

### Busy Periods
No detalhe, dentro de um `<details>` fechado ("Ver as datas ocupadas em lista"), por baixo do calendário: lista "dd/mm/aaaa – dd/mm/aaaa · Alugada/Manutenção". Com datas escolhidas, o
período que coincide fica num fundo vermelho muito claro com "coincide com as suas datas".

### Rental Quote
No detalhe, por cima de "Adicionar ao carrinho": "5 dias × 395,96 €" à esquerda e o total a 800 à direita, numa
caixa rebento. Só aparece quando as datas estão livres; com datas ocupadas aparece um alerta com o motivo. Para
visitantes sem conta, o botão é "Entrar para pedir" (trigo).

No telemóvel (abaixo de 576px), o Machine Card fica horizontal: miniatura de 6,5rem à esquerda e texto à
direita.

### Status Badge
Um badge do Bootstrap com a cor dada pelo próprio enum (`badge()`) e o texto em português (`label()`). Máquina:
Disponível = verde-folha, Em manutenção = trigo, Indisponível = vermelho. No Machine Card, "Em manutenção" usa o
modificador `.badge--quiet` (palha #fff4cc com texto terra #6b4f2a e borda terra a 35%), para não competir com o
amarelo-trigo das ações (The Trigo Raro Rule); o enum não muda.

### Rental Steps (componente-assinatura)
A linha do tempo do aluguer: Pendente → Aprovado → Ativo → Devolvido, em blocos de 0,85rem a 600. Os passos por
fazer ficam num verde muito ténue com texto cinzento, os concluídos em rebento com texto verde do campo, e o passo
atual em amarelo-trigo com texto verde-floresta.

### Stat Card
O número do dashboard: valor grande (1,9rem, 800, verde-floresta), rótulo em maiúsculas terra e um emoji à
direita. Sem borda, só uma borda esquerda de 5px que dá a cor: verde (padrão), trigo, vermelho ou azul.

### Inputs
Os campos do Bootstrap através de `<x-form.input>`, `<x-form.select>` e `<x-form.textarea>`: rótulo sempre
visível por cima e a mensagem de erro de validação logo por baixo, em português. Foco com o anel verde-folha.

### Empty State
Um cartão centrado com um ícone num círculo rebento, a mensagem em terra, uma sugestão do que tentar e, quando
faz sentido, um botão para o próximo passo (ex.: "Limpar filtros").

## Do's and Don'ts

### Do:
- **Do** usar as variáveis `$agro-*` de `resources/scss/app.scss` e as cores semânticas do Bootstrap (`primary`,
  `success`, `warning`, `danger`) em vez de novos valores hexadecimais.
- **Do** usar os componentes partilhados (`<x-page-header>`, `<x-machine-card>`, `<x-status-badge>`,
  `<x-stat-card>`, `<x-empty-state>`, `<x-rental-steps>`, `<x-form.*>`) antes de escrever marcação nova.
- **Do** pôr texto verde-floresta (#1f4d2b) sobre qualquer fundo amarelo-trigo (#f2b705).
- **Do** mostrar o preço sempre como `.price-tag` com "/ dia", formatado `1 234,50 €`.
- **Do** manter o texto do corpo a 1rem ou mais e os botões com área de toque confortável, a pensar em quem tem
  mais idade.
- **Do** usar `<x-icon name="…">` para ícones (já vem com `aria-hidden`); o texto ao lado diz o que é.
- **Do** usar controlos de formulário no tamanho normal do Bootstrap (nada de `-sm` em formulários públicos).

### Don't:
- **Don't** fazer o AgroRent parecer uma startup tecnológica: nada de gradientes roxos, fundos escuros nem
  brilhos de vidro.
- **Don't** fazer o AgroRent parecer uma loja de descontos: nada de vermelhos berrantes, "PROMO", contagens
  decrescentes nem urgência fabricada. O vermelho (#c0392b) é só para erros, "Indisponível" e "Sair".
- **Don't** fazer o AgroRent parecer um portal do Estado: nada de páginas cinzentas, tabelas sem fim de texto
  miúdo nem jargão administrativo.
- **Don't** espalhar o amarelo-trigo: um ou dois acentos por ecrã, no máximo.
- **Don't** usar sombras pretas ou fortes; as sombras são verdes e suaves (ver Elevation & Depth).
- **Don't** usar preto puro (#000) para texto; usar a tinta (#22301f) ou o verde-floresta.
- **Don't** usar emojis nem setas de texto (→) como ícones; usar `<x-icon>`.
- **Don't** usar `text-success` (#4caf50) para texto sobre fundos claros: fica com 2,5:1. Usar `text-primary` ou o
  verde-floresta.
- **Don't** trazer outra biblioteca de UI, ícones ou fontes externas: Bootstrap 5, fonte do sistema e `<x-icon>`.
