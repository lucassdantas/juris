# Arquitetura

## Decisão central: monolito modular em Laravel

Um único deploy, camadas claras por dentro. Para um produto novo, de um desenvolvedor, com custo mínimo, microserviços/SPA separada/API pública seriam over-engineering. O Inertia elimina a necessidade de manter uma API REST paralela ao front — menos superfície de ataque, menos código.

Por que Laravel: você já domina (projeto anterior era Laravel 11 + Inertia), ecossistema resolve de graça o que dá trabalho (auth, filas, migrations, policies, notificações, agendador), e um monolito Laravel roda inteiro numa VPS barata.

## Camadas

```
HTTP (Controller + FormRequest + Middleware)   ← só coordena; zero regra de negócio
   ↓ dados validados (arrays tipados ou DTOs)
Aplicação (Actions)                            ← casos de uso; transações; auditoria
   ↓
Domínio (Models, ValueObjects, Enums, regras)  ← o coração; máximo de teste unitário
   ↓
Infraestrutura (Eloquent/DB, Storage, Mail,
  PaymentGateway, CourtDataProvider)           ← adaptadores; troca sem tocar no resto
```

### Controller (fino)
```php
public function store(StoreLegalCaseRequest $request, CreateLegalCase $action)
{
    $case = $action->execute($request->user(), CaseData::fromRequest($request));
    return redirect()->route('cases.show', $case)->with('success', 'Processo criado.');
}
```
Regra: controller não contém `if` de negócio. Se contém, a lógica desce para a Action.

### Actions (casos de uso)
`app/Actions/{Modulo}/VerboSubstantivo.php` — `CreateLegalCase`, `RegisterPayment`, `PromoteMemberToUser`. Uma classe, um `execute()`. É a unidade natural de: transação de banco, gravação de auditoria, disparo de eventos/notificações. Também é o que o teste de integração exercita.

### Domínio
- **Models Eloquent** carregam relações, scopes e invariantes simples. Não fazem HTTP, não conhecem gateway de pagamento.
- **Value Objects** (`app/ValueObjects/`): imutáveis, validam no construtor.
  - `Money` — centavos int + moeda. Soma, subtração, formatação pt-BR. Baseado em `brick/money`.
  - `Cnj` — número unificado do CNJ com validação do dígito verificador (módulo 97).
  - `Cpf` / `Cnpj` — validação de dígitos.
- **Enums** (`app/Enums/`): `CasePhase`, `CaseStatus`, `EventType`, `EntryStatus`, `MemberRole`, `TicketStatus`... com métodos `label()` para a UI.
- **Serviço de domínio** só quando a regra não pertence a um model. Em `app/Support/Deadlines/` moram **dois** serviços com nomes deliberadamente distintos, porque respondem perguntas diferentes:
  - `DeadlineStatusCalculator` — *"que **cor** tem esse prazo hoje?"* (semáforo vermelho/âmbar/verde a partir de `starts_at`).
  - `BusinessDayCalculator` — *"em que **data** cai o prazo?"* (contagem em dias úteis do CPC: feriados, recesso forense, prazo em dobro, termo inicial do DJe). Puro; a tabela de feriados chega por `WorkspaceHolidayProvider`.
  - `LegalTime::TIMEZONE` — o fuso do domínio (`America/Sao_Paulo`), lido daqui por todos e nunca de `config('app.timezone')`.

### Infraestrutura — ports & adapters (só onde a troca é real)
```php
interface PaymentGateway {
    public function createCustomer(Workspace $w): GatewayCustomer;
    public function createSubscription(Workspace $w, Plan $plan, int $seats): GatewaySubscription;
    public function cancelSubscription(string $gatewayId): void;
    public function parseWebhook(Request $request): ?PaymentEvent;  // normaliza p/ evento interno
}
```
Implementações: `app/Services/Asaas/AsaasGateway.php` (primeira), depois `MercadoPagoGateway` se precisar. Bind por config no `AppServiceProvider`. O resto do sistema só conhece a interface e os eventos internos (`PaymentConfirmed`, `PaymentFailed`, `SubscriptionCanceled`) — trocar de gateway = escrever um adapter novo, zero mudança no domínio.

Mesmo padrão para `CourtDataProvider` (DataJud) e `CompanyDataProvider` (BrasilAPI).

**Onde NÃO usar interface:** Eloquent, Storage, Mail — o Laravel já abstrai (troca por config/driver). Repository genérico por cima do Eloquent é camada morta; não fazer.

### Portabilidade de banco (requisito seu)
- Só schema builder nas migrations, sem `DB::statement` vendor-specific.
- Sem JSON operators exóticos em query crítica; sem triggers/stored procedures.
- Eloquent + Query Builder geram SQL portável; qualquer `whereRaw` precisa de justificativa em comentário.
- Resultado: trocar Postgres ↔ MySQL = mudar `.env` + rodar migrations.

## SOLID sem cerimônia

- **S** — Actions de caso único, VOs de conceito único, componentes React de responsabilidade única.
- **O/D** — interfaces nos pontos de troca real (gateway, tribunal, IA); injeção via container.
- **L/I** — interfaces pequenas e específicas (o `PaymentGateway` acima tem 4 métodos, não 20).
- Não criar interface "por via das dúvidas". Duas implementações reais ou troca planejada = interface. Caso contrário, classe concreta.

## Frontend (Inertia + React + TS)

```
resources/js/
├── Pages/{Modulo}/Index.tsx …       # 1 página = 1 rota Inertia; só composição
├── Components/ui/                   # design system (Button, Modal, Table, Badge…)
├── Components/{modulo}/             # componentes do módulo (CaseTimeline, DeadlineBadge…)
├── Layouts/AppLayout.tsx            # sidebar + topbar do redesign
├── lib/                             # formatMoney, formatCnj, date helpers
└── types/                           # tipos espelhando DTOs do backend
```
- Página > ~200 linhas → extrair componentes. Componente usado em 2+ módulos → sobe para `ui/`.
- Dinheiro chega do backend como `{ amount_cents, formatted }` — o front **exibe** `formatted`, nunca calcula dinheiro em JS.
- Formulários com `useForm` do Inertia; erros de validação vêm do FormRequest automaticamente.

## Performance (o suficiente, sem exagero)

- Eager loading obrigatório em listagens (`with()`); dev com `Model::preventLazyLoading()` ligado para pegar N+1 em desenvolvimento.
- Paginação em toda listagem. Índices definidos junto com a migration (ver 02-banco-de-dados.md).
- Trabalho lento (e-mail, consulta a tribunal, IA, webhook) → fila, nunca no request.
- Cache só quando uma métrica doer (contadores do Meu Dia são queries indexadas baratas — não cachear antecipadamente).
