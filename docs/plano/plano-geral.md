# Juris — Plano Geral (o "plano de planos")

**Objetivo:** SaaS de gestão jurídica distribuído gratuitamente a advogados-piloto, evoluindo com feedback, com custo mínimo e caminho claro de crescimento.

**Método:** cada fase é um mini-projeto: planejar → implementar → testar → validar com usuários → só então a próxima. Cada fase termina com o sistema **funcionando e deployável** (nunca meio-quebrado). Antes de iniciar uma fase, escrever o plano detalhado dela em `docs/plano/fases/fase-NN.md`.

## Fases

### Fase 0 — Fundação ✦ (pré-requisito de tudo)
- Repositório novo (git init), Laravel 12 + Inertia v2 + React + TS + Tailwind.
- Autenticação (registro, login, verificação de e-mail, reset de senha, rate limiting).
- Multi-tenancy: `workspaces`, trait `BelongsToWorkspace`, testes de isolamento.
- Design system a partir do redesign: tokens de cor/tipografia, layout com sidebar, componentes base (Button, Input, Modal, Table, Badge de semáforo, Tabs).
- Infra de qualidade: Pint, CI (GitHub Actions), Pest configurado, factories base.
- Logs estruturados + tabela `audit_logs` + middleware de request-id.
- **Pronto quando:** usuário se registra, cria workspace, vê shell "Meu Dia" vazio; CI verde.

### Fase 1 — Pessoas
- CRUD de pessoas (PF/PJ), VO de CPF/CNPJ com validação de dígito, busca, abas por papel (tela 2c do design), modal Nova Pessoa (4a).
- Preenchimento por CNPJ via BrasilAPI (gratuita) atrás de interface `CompanyDataProvider`.
- **Pronto quando:** advogado cadastra clientes e partes com dados validados.

### Fase 2 — Processos e Hub do Processo
- CRUD de processo: cadastro manual (3a) e por número CNJ, VO `Cnj` com validação de dígito verificador.
- Vínculo de partes com papel por processo (`case_parties`), responsáveis, fases (enum), áreas.
- Hub do processo: visão geral, partes, linha do tempo de andamentos manuais (1c).
- Lista com busca, filtros (2b) e semáforo de prazo (1b).
- **Pronto quando:** fluxo completo cliente → processo → andamentos funciona.

### Fase 3 — Agenda, Prazos e "Meu Dia"
- `calendar_events` com tipos (prazo fatal, audiência, reunião, lembrete), vínculo opcional a processo.
- Semáforo único de prazo em todo o sistema (vermelho hoje/vencido · âmbar ≤7d · verde).
- Agenda semanal (1d) e a home "Meu Dia" (1a): prazos, agenda do dia, contadores.
- Notificações internas (sino) + e-mail diário de prazos (job agendado).
- **Pronto quando:** advogado abre o sistema e sabe o que vence hoje. É o coração do produto — testar exaustivamente o cálculo de prazos.

### Fase 4 — Documentos
- Upload seguro (validação MIME, storage privado, rota autenticada), vínculo a processo.
- Listagem por recentes/processo, modelos (templates) (2d).
- Versões simples de documento (v1, v2...).
- **Pronto quando:** documentos organizados por processo com download seguro.

### Fase 5 — Financeiro
- `financial_entries`: honorários (contratuais, êxito, mensais), custas, despesas; parcelamento; status (aberto, pago, atrasado).
- Dashboard do mês (1e): recebido, a receber, em atraso. Financeiro por processo (aba do hub).
- Tudo com VO `Money` (centavos). Exportação CSV.
- **Pronto quando:** advogado controla honorários e vê atrasos. (Aqui ainda é controle interno — não é cobrança do SaaS.)

### Fase 6 — Equipe, papéis e assentos
- Papéis: admin, advogado, assistente (Policies por papel).
- "Responsável sem acesso" (advogado cadastrado sem login — 4b) vs. usuário com assento.
- Convite por e-mail, promoção de responsável a usuário.
- **Pronto quando:** escritório com N usuários e correspondentes gratuitos funciona.

### Fase 7 — Billing do SaaS (assinaturas)
- Interface `PaymentGateway` + primeira implementação (Asaas: Pix, boleto, cartão — ver docs/infra/hospedagem-e-custos.md).
- Planos Individual / Escritório por assento (4c), trial, webhooks idempotentes, tela "Plano e cobrança".
- Período gratuito para os advogados-piloto: flag `is_founding_partner` / cupom 100%.
- **Pronto quando:** cobrança recorrente real funciona em sandbox e produção.

### Fase 8 — Painel administrativo + Tickets
- Área `/admin` (guard próprio, só staff): lista de workspaces, plano, status de pagamento, últimos acessos, contadores de uso.
- Visualização de erros da aplicação (tabela `error_logs` + link Sentry) e de `audit_logs`.
- Tickets: usuário abre ticket dentro do app (assunto, mensagem, anexo); admin responde; e-mail nos dois sentidos.
- **Pronto quando:** você opera o SaaS sem acessar o banco na mão.

### Fase 9 — Integração com tribunais
- Interface `CourtDataProvider` + implementação da **API pública DataJud (CNJ)** — gratuita — para busca por número CNJ (2a) e captura de movimentações.
- Job diário de acompanhamento de processos monitorados → cria andamentos + notificações ("Movimentações novas" do Meu Dia).
- **Pronto quando:** cadastrar por CNJ preenche dados reais e movimentações chegam sozinhas.
- *Nota:* fica depois do billing de propósito — é a integração de maior risco/instabilidade externa; o produto já é útil sem ela via cadastro manual.

### Fase 10 — Diferenciais do plano Escritório
- Portal do cliente (acesso restrito a processos/faturas do cliente).
- Assistente de IA (resumos de andamentos, minutas) — API Anthropic, atrás de interface.
- Relatórios de produtividade, divisão de honorários por sócio.
- **Planejar só quando chegar aqui**, com feedback real dos pilotos.

## Regras do processo de desenvolvimento

1. Uma fase por vez. Não começar a próxima com a anterior sem testes verdes.
2. Cada fase: plano detalhado → migrations → testes de domínio → implementação → testes feature → UI → revisão.
3. Feedback dos advogados-piloto pode reordenar as fases 4–6 — o plano é vivo.
4. Mudança arquitetural → ADR em `docs/decisoes/`.
