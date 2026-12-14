# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Cliente (principal):** pequenos agricultores dos Açores, com explorações pequenas, que precisam de uma máquina
  ou alfaia uns dias por ano e para quem não compensa comprá-la. Muitos têm mais idade e pouca prática digital.
  O trabalho que vêm fazer: encontrar a máquina certa na sua ilha, ver se está livre nas datas de que precisam,
  juntar tudo num só pedido e acompanhar o estado (pendente → aprovado → ativo → devolvido) e o pagamento.
- **Administrador:** quem gere a frota. Mantém o catálogo (categorias, modelos, localizações, máquinas, fotos),
  aprova ou rejeita pedidos máquina a máquina, regista levantamentos, devoluções, penalizações, manutenções e
  estados de pagamento, e acompanha o negócio no dashboard.

## Product Purpose

Plataforma web de aluguer ao dia de máquinas agrícolas (tratores, ceifeiras-debulhadoras, motocultivadores) e de
acessórios/alfaias (pulverizadores, enfardadeiras, reboques), com levantamento numa localização dos Açores.

É um **projeto académico** (Programação Web 2026/2027, grupo de 3; entrega a 11/12/2026, defesa individual a
18/12/2026). Sucesso = cumprir os requisitos RF01–RF21 e RNF01–RNF07 (`docs/requisitos.txt`) e apresentar na defesa
uma interface profissional, coerente entre as três partes do grupo e fácil de explicar.

## Positioning

Aluguer agrícola local e insular: o catálogo está organizado por ilha/localização (Ponta Delgada, Ribeira Grande,
Lagoa, Angra do Heroísmo, Horta, Vila do Porto), e várias máquinas, cada uma com as suas datas, seguem num único
pedido e num único pagamento.

## Operating Context

- Cliente: pesquisa no catálogo (filtros por categoria, marca/modelo, localização, preço e disponibilidade entre
  duas datas) → detalhe da máquina → carrinho → submissão do pedido → acompanha alugueres e pagamentos.
- Regra "primeiro paga, depois leva a máquina": o levantamento só é registado com o pagamento `pago`.
- Administrador: trabalha em listagens e formulários de back-office e no dashboard (Chart.js).
- Login e registo através do Auth0; depois do primeiro login o cliente completa o perfil (morada, telefone, NIF).

## Capabilities and Constraints

- Laravel 12 + Blade + **Bootstrap 5** (via Vite), MySQL/MariaDB (XAMPP). Sem SPA, Livewire, Inertia, Filament
  ou Nova: só controllers e views Blade com `@extends`/`@section`.
- Código simples e explicável na defesa oral; não introduzir frameworks nem bibliotecas de UI novas.
- Interface, mensagens, validação e comentários em **português de Portugal**.
- Responsivo em computador, tablet e telemóvel (RNF04).
- Terminologia fixa dos estados: máquina `Disponível` / `Em manutenção` / `Indisponível`; aluguer `Pendente`,
  `Aprovado`, `Ativo`, `Devolvido`, `Rejeitado`, `Cancelado`; pagamento `Pendente`, `Pago`, `Falhado`, `Cancelado`;
  papéis `admin`, `cliente`.
- Dinheiro mostrado como `1 234,50 €`, datas como `d/m/Y`.
- Trabalho dividido em três áreas (A: utilizadores/Auth0/dashboard; B: inventário e catálogo; C: alugueres e
  pagamentos). Alterações de UI partilhada (layout, tema, componentes) têm de ser combinadas com o grupo.

## Brand Commitments

- Nome **AgroRent**, logótipo em `public/images/logo.svg` (`<x-logo />`), favicon em `public/favicon.svg`.
- Frase de destaque atual: "A máquina certa, no dia certo."
- Tom: próximo e direto, trata o cliente por "você"/forma de cortesia ("Registe-se grátis", "Escolha as datas").

## Evidence on Hand

- Catálogo de demonstração gerado pelos seeders: marcas e modelos reais (John Deere, New Holland, Kubota, Fendt,
  Claas, Massey Ferguson), 200 máquinas, alugueres em todos os estados.
- Imagens: `public/images/hero-campo.jpg` e imagens de exemplo por categoria em `public/images/placeholders`,
  geradas por IA (só ilustrativas; SVG onde ainda não há imagem). **Não há fotografias reais** das máquinas.
- Não existem testemunhos, clientes reais, preços de mercado validados nem números de negócio: não inventar.

## Product Principles

1. **Claro para quem tem pouca prática digital:** linguagem simples, passos óbvios, sem jargão técnico.
2. **Disponibilidade e preço sempre visíveis:** o cliente nunca deve ter de adivinhar se a máquina está livre ou quanto vai pagar (dias × preço diário).
3. **O estado de cada pedido é transparente:** em que passo está, o que falta e quem tem de agir.
4. **Coerência entre as três partes do grupo:** os mesmos componentes, estados e formatos em todo o site.
5. **Simples de explicar na defesa:** soluções conhecidas e legíveis valem mais do que efeitos.

## Accessibility & Inclusion

- Utilizadores mais velhos: texto legível em tamanho confortável, alvos de toque grandes, contraste suficiente,
  rótulos explícitos nos formulários e mensagens de erro claras em português.
- Sem norma formal exigida além do RNF04 (interface responsiva).
