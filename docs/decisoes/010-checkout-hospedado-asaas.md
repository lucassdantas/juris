# ADR 010 — Checkout hospedado do Asaas, sem captura de cartão

*Fase 7 (Billing). Status: **implementado**.*

## Contexto

A Fase 7 precisa cobrar recorrência com Pix, boleto e cartão, sem custo fixo mensal e com API adequada para SaaS brasileiro — o Asaas foi escolhido em `docs/infra/hospedagem-e-custos.md`. Falta decidir *como* o sistema fala com o Asaas para capturar a forma de pagamento na assinatura.

O Asaas oferece duas rotas: (1) o sistema informa `billingType: CREDIT_CARD` na criação da assinatura e envia o número do cartão, CVV e dados do titular diretamente na chamada da API; ou (2) `billingType: UNDEFINED`, e o Asaas devolve uma URL de checkout hospedado por eles, onde o próprio cliente escolhe e digita a forma de pagamento.

## Decisão

Sempre `billingType: UNDEFINED`. `PaymentGateway::createSubscription()` devolve a URL do checkout hospedado (`SubscriptionCreated::$checkoutUrl`); a tela "Plano e cobrança" apenas redireciona para lá. Nenhum campo de cartão, CVV ou dado de pagamento passa pelo backend ou pelo frontend do Juris em nenhum momento.

## Consequência

- **Zero escopo de PCI-DSS**: o sistema nunca vê, processa nem armazena número de cartão — a obrigação de conformidade fica inteiramente do lado do Asaas, que já é certificado para isso. Coerente com a regra 8 do CLAUDE.md (dado sensível nunca solto sem necessidade real).
- **Menos superfície de ataque**: não existe formulário de cartão no Juris para validar, sanitizar ou proteger contra XSS/injeção — uma classe inteira de bug simplesmente não existe aqui.
- **UX um passo mais longa**: assinar exige sair para o domínio do Asaas e voltar, em vez de um formulário embutido. Aceitável — a ação acontece raramente (assinar, trocar de plano), não é um fluxo do dia a dia do advogado.
- **Boleto e Pix ficam "de graça"**: como o cliente escolhe a forma de pagamento na tela do próprio Asaas, oferecer as três formas custou zero linhas de código extra além de já usar `UNDEFINED`.

## Alternativas descartadas

- **Capturar cartão direto via API (`CREDIT_CARD` com `creditCard`/`creditCardHolderInfo` no payload)**: economiza o redirecionamento, mas coloca dado de titular de cartão trafegando pelo backend do Juris — mesmo sem persistir, é escopo de PCI-DSS SAQ A-EP no mínimo, desproporcional para o estágio atual do produto (poucos escritórios-piloto). Rejeitado.
- **Tokenização client-side (Asaas.js) para nunca o backend ver o cartão cru**: reduz o escopo de PCI para SAQ A, mas ainda exige tela de checkout própria, mais JS de terceiro carregado no app, e mantém cartão fora só se implementado com cuidado. Adiado — se o redirecionamento hospedado se mostrar um atrito real de conversão com os pilotos, é o próximo passo a avaliar, não uma reescrita.

## Fora de escopo, com motivo

- **Emissão de nota fiscal**: o Asaas oferece emissão integrada, mas fica para quando houver receita real acima do teste com pilotos.
- **Trocar de gateway**: a interface `PaymentGateway` existe exatamente para isolar essa decisão — se o Asaas não servir, o adapter troca, o domínio não muda.
