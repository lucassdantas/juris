# Design System — extraído de `Juris Redesign.html`

Direção: **serifada editorial + verde-tinta sobre papel quente, densidade calma.**

## Tokens

- **Cores:** papel `#EBE8E1` (fundo), verde-tinta `#22382F` (marca, sidebar, títulos), dourado `#B07C24` (acento — o "." do logo, destaques), branco para cartões. Semáforo de prazo: vermelho (vencido/hoje), âmbar (≤ 7 dias), verde (em dia) — **único e idêntico em todo o sistema**.
- **Tipografia:** serifada (Georgia/similar) para títulos e marca; sans (Instrument Sans) para UI; **IBM Plex Mono para números de processo CNJ e valores** — dados "duros" sempre em mono.
- Implementar como tokens Tailwind (`tailwind.config` → cores `paper`, `ink`, `gold`, `deadline-{red,amber,green}`) + componentes em `Components/ui/`.

## Decisões de produto embutidas no design

- Home = **"Meu Dia"**: cockpit que responde "o que vence e o que acontece hoje" (ataca a ansiedade de prazo — proposta de valor nº 1).
- Sem tela de "Notificações" (vira sino + Meu Dia); "Modelos" vive dentro de Documentos, não na navegação.
- Assistente de IA é uma barra discreta, nunca chat intrusivo.
- Navegação fixa: Meu Dia · Processos · Agenda · Financeiro · Pessoas · Documentos; seção "Escritório": Equipe · Plano e cobrança.

## Inventário de telas (referência por código do mockup)

| Código | Tela | Fase |
|---|---|---|
| 1a | Meu Dia (home) | 3 |
| 1b | Lista de processos com semáforo | 2 |
| 1c | Hub do processo (visão geral + timeline) | 2 |
| 1d | Agenda semanal com tipos | 3 |
| 1e | Financeiro (mês, lançamentos) | 5 |
| 1f | Mobile companion (responsivo do Meu Dia) | 3 (responsivo desde o início) |
| 2a | Modal novo processo — busca no tribunal (CNJ) | 2 (busca real na 9) |
| 2b | Painel lateral de filtros | 2 |
| 2c | Pessoas (abas por papel) | 1 |
| 2d | Documentos (recentes, por processo, modelos) | 4 |
| 3a | Novo processo — cadastro manual | 2 |
| 4a | Modal nova pessoa (PF/PJ, busca CNPJ) | 1 |
| 4b | Equipe — assentos vs. responsáveis sem acesso | 6 |
| 4c | Plano e cobrança (Individual R$89 / Escritório R$149/assento) | 7 |

Conceitos importantes do design: papel da pessoa é definido **por processo** (não na pessoa); caso pré-processual pode ganhar nº CNJ depois sem perder histórico; "responsável sem acesso" é gratuito e ilimitado — cobra-se por assento (login).
