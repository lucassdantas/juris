# Infraestrutura, Hospedagem e Custos

## VPS vs. hospedagem compartilhada — resposta direta

**Sim, VPS. Hospedagem compartilhada é ruim para este sistema**, e não por preconceito:

1. Sem worker de fila confiável (e-mails, consulta a tribunais, webhooks dependem de fila);
2. Cron limitado ou inexistente (o agendador do Laravel precisa rodar a cada minuto);
3. Sem controle de versão de PHP/extensões, sem SSH decente, deploy vira FTP;
4. Vizinhos barulhentos + IP compartilhado (reputação de e-mail, blacklists);
5. **LGPD:** você não controla onde os dados moram nem quem acessa o servidor. Para dados de processos judiciais, isso é inaceitável.

Uma VPS de entrada custa o mesmo ou menos que hospedagem compartilhada "boa".

## Setup recomendado por estágio

### Estágio 1 — pilotos gratuitos (agora) · ~R$ 30–60/mês
- **1 VPS 2 vCPU / 4 GB / 40 GB NVMe.** Opções: Hetzner CX22 (~€4,5/mês, melhor custo-benefício; latência Europa→BR ~200ms é ok para web app com Cloudflare na frente) ou, se quiser latência mínima, VPS nacional/região SA (Hostinger BR, Contabo, DigitalOcean com região próxima) na faixa de R$ 30–60.
- Tudo na mesma máquina: nginx + PHP-FPM 8.3 + PostgreSQL 16 + worker de fila (systemd) + cron do scheduler. Para dezenas de escritórios, sobra recurso.
- **Cloudflare (free):** DNS, proxy, TLS, WAF básico, cache de assets — de graça e esconde o IP da VPS.
- **E-mail transacional:** Resend ou Brevo (free tier ~3k e-mails/mês). Nunca enviar SMTP da própria VPS.
- **Backups (inegociável):** `deploy/backup.sh` roda diário via cron, com `restic` (incremental, deduplicado, criptografado ponta a ponta) sobre **Cloudflare R2** (10 GB free, sem custo de saída) — banco (`pg_dump`) e `storage/app/private/documents` no mesmo repositório, na mesma execução, para que um restore nunca traga o banco de um dia e os arquivos de outro. Retenção em camadas (30 diários / 8 semanais / 6 mensais) com poda automática e verificação de amostra a cada execução (`restic check --read-data-subset=5%`). Motivo da escolha, e o que foi descartado (tar completo diário, `rclone sync`), em [ADR 006](../decisoes/006-backup-de-arquivos.md). **Testar o restore uma vez por mês** — vira passo do roteiro de aceite, não só recomendação aqui. Snapshot semanal da VPS no provedor como segunda camada.
- **Sentry free** para erros; logs locais rotacionados.
- Custo total: **VPS + domínio (~R$ 40/ano) ≈ R$ 40–70/mês.**

### Estágio 2 — primeiros pagantes · ~R$ 100–200/mês
- Subir a VPS de tamanho (4 vCPU/8 GB) — escala vertical é um clique e resolve por muito tempo.
- Redis para cache/fila/sessão. Backups para intervalo de 6h no financeiro.
- Uptime monitoring (UptimeRobot free / Better Stack free).

### Estágio 3 — crescimento real
- Separar: VPS app + Postgres gerenciado (com PITR) OU segunda VPS de banco.
- Documentos direto no object storage (S3-compatível) — o código já usa `Storage::`, é troca de driver, zero refactor. (Por isso não usamos caminho de disco hardcoded em lugar nenhum.)
- Só aqui vale pensar em load balancer/segunda app VPS. Provavelmente meses/anos à frente.

## Deploy

- **GitHub Actions + Deployer (PHP)** — gratuito: push na main verde → build de assets no CI → deploy atômico por symlink (releases/ + shared/) → `php artisan migrate --force` → reload PHP-FPM. Rollback = apontar symlink para o release anterior.
- Zero-downtime, sem pagar Forge/Ploi por enquanto (Forge ~US$12/mês fica como conforto futuro, não necessidade).
- Provisionamento da VPS documentado em script (`deploy/provision.sh`): idempotente, do zero ao app rodando — a VPS nunca pode ser "artesanal e irreproduzível".
- Ambientes: `local` → `production`. Staging por enquanto é desperdício; o sandbox do gateway + suite de testes cobre.

## Gateway de pagamento (fase 7)

Critérios: Pix + boleto + cartão recorrente (advogado brasileiro paga por Pix/boleto), API decente, custo fixo zero.

- **Recomendado: Asaas** — assinaturas nativas com Pix/boleto/cartão, sem mensalidade, webhooks bons, feito para SaaS BR.
- Alternativas documentadas: Mercado Pago (marca conhecida, API pior para assinatura), Stripe (melhor API do mundo, mas Pix limitado e liquidação em BRL com atrito), Pagar.me.
- A escolha fica atrás da interface `PaymentGateway` (ver docs/arquitetura/visao-geral.md) — trocar depois é escrever um adapter, não reescrever o billing.

## Serviços externos e custos-resumo

| Item | Serviço | Custo inicial |
|---|---|---|
| VPS | Hetzner/Hostinger/DO | R$ 30–60/mês |
| Domínio | Registro.br | ~R$ 40/ano |
| DNS/CDN/WAF | Cloudflare free | R$ 0 |
| E-mail transacional | Resend/Brevo free | R$ 0 |
| Backups | R2/B2 | ~R$ 0–5/mês |
| Erros | Sentry free | R$ 0 |
| CI | GitHub Actions free | R$ 0 |
| Dados de tribunal | **API pública DataJud/CNJ** | R$ 0 |
| CNPJ | BrasilAPI | R$ 0 |
| Gateway | Asaas | % por transação, sem fixo |
| **Total** | | **≈ R$ 40–70/mês** |
