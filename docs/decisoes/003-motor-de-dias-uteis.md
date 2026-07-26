# ADR 003 — Motor de contagem em dias úteis (CPC art. 219)

*Fase 3 (fechamento). Status: **implementado**. Resolve a pendência do [ADR 002](002-contagem-de-prazo-em-dias-uteis-pendente.md).*

## Contexto

Até aqui o advogado calculava o prazo na mão e digitava a data no formulário. Contar prazo processual é um procedimento com regras fechadas — dias úteis (art. 219), exclusão do dia do começo (art. 224), prorrogação quando início ou vencimento caem em dia não útil (§1º), o termo inicial do DJe (§§2º-3º), o recesso de 20/12 a 20/01 (art. 220) e o prazo em dobro (arts. 183, 186 e 229) — e é justamente o tipo de conta que a máquina faz sem cansar. Deixá-la com o humano era a maior dívida do módulo de prazos.

## Decisões

### 1. Duas classes, duas perguntas

- `DeadlineStatusCalculator` — *"que **cor** tem esse prazo hoje?"* (semáforo, já existia).
- `BusinessDayCalculator` — *"em que **data** cai o prazo?"* (este motor).

O nome genérico `DeadlineCalculator` foi aposentado para que ninguém mexa na peça errada.

### 2. Feriados nacionais são **calculados**, nunca semeados nem buscados numa API

`NationalHolidays` computa os fixos (lei federal, incluindo Consciência Negra desde a Lei 14.759/2023) e deriva os móveis da Páscoa por aritmética — Carnaval (segunda e terça), Quarta-feira de Cinzas, Sexta-feira Santa e Corpus Christi. Vale para qualquer ano, sem internet e sem manutenção.

Alternativas descartadas, e por quê:

| Alternativa | Por que não |
|---|---|
| Tabela semeada com os feriados | Feriado móvel exigiria um seed novo todo ano — dívida que vence em silêncio e produz data errada quando ninguém lembrar. |
| API pública de feriados | A BrasilAPI só tem os **nacionais** (que já sabemos calcular); as que prometem municipais são pagas e de cobertura incompleta; e **nenhuma** conhece a portaria de suspensão de expediente do fórum local. Pior: faria o cálculo de um prazo fatal depender de a rede estar no ar e a resposta estar certa. |

A Páscoa usa o algoritmo Gregoriano Anônimo em PHP puro em vez de `easter_days()`: a extensão `calendar` não está habilitada no `php.ini` do projeto, e quatro datas por ano não justificam criar um requisito de deploy.

### 3. Estadual, municipal e portaria são dados do escritório

Tabela `holidays`, escopada por workspace, com CRUD em **Configurações → Feriados**. É o que nenhum algoritmo e nenhuma API podem saber pelo escritório. Datas fixas (aniversário da cidade) marcam `recurs_annually` e o provider as expande em cada ano.

Alterar essa lista **muda as datas que o escritório calcula dali em diante**, então: escrita restrita a admin/advogado (`HolidayPolicy`) e auditada.

### 4. A direção do erro importa, e ela é assimétrica

Tratar por engano um dia útil como feriado empurra o vencimento para **depois** do real — é a direção que perde prazo. O inverso (contar um feriado como dia útil) antecipa a data, o que no máximo faz protocolar antes.

Por isso a proteção não é prometer uma tabela perfeita, e sim **tornar a conta auditável**:

- a data calculada entra no formulário como **sugestão que o advogado confirma** ("Usar esta data"), nunca preenchida sozinha;
- a tela mostra publicação, início da contagem e **cada dia pulado com o motivo** ("Sábado", "Tiradentes (feriado nacional)", "Recesso forense (CPC art. 220)", "Aniversário da cidade (feriado do escritório)");
- os feriados nacionais aparecem na tela de Configurações, para o advogado ver o que o sistema considera antes de confiar nele.

### 5. Domínio puro, banco na borda

`NationalHolidays`, `HolidayCalendar`, `BusinessDayCalculator` e `DeadlineComputation` não tocam banco, relógio nem config: recebem datas e devolvem datas. `WorkspaceHolidayProvider` é a única ponte com a tabela. É o que permite a tabela de casos unitária exaustiva rodando em milissegundos, sem fixture.

### 6. `holidays.date` é string 'Y-m-d', não cast de data do Eloquent

O cast `date` grava `"2026-08-12 00:00:00"`. O Postgres trunca isso na coluna `DATE`; o SQLite guarda literal. Resultado: a mesma regra `unique` e o mesmo `BETWEEN` se comportariam **diferente nos dois bancos** — quebrando a portabilidade exigida no CLAUDE.md (o bug foi pego por teste, com a validação de duplicidade passando batido no SQLite). Um dia não tem hora: um accessor/mutator mantém a string canônica e os dois bancos concordam.

## Escopo deliberadamente de fora

- **Suspensão e interrupção de prazo** (art. 221: obstáculo criado pela parte, força maior, suspensão por convenção): dependem de decisão no processo, não de calendário. O advogado ajusta a data na mão.
- **Prazos em dias corridos** (materiais, prescricionais): o formulário aceita a data direto, como sempre.
- **Remover um feriado nacional** num workspace que teve expediente: caso raro; se aparecer, vira migration nova e não edição desta.

## Consequência

- O advogado informa "intimado em X, 15 dias úteis" e recebe a data, com o raciocínio à vista.
- A contagem alimenta o mesmo `starts_at` — semáforo, agenda, Meu Dia e digest não mudaram em nada.
- O ADR 002 está resolvido; a pendência sai do índice e do módulo.
