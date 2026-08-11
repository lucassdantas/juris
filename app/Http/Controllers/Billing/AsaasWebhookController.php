<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\BillingWebhookEvent;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Support\Billing\AsaasPaymentEventMapper;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Recebe os eventos de pagamento do Asaas (https://docs.asaas.com/docs/webhook).
 * Fora de auth/verified e isento de CSRF (bootstrap/app.php) — quem chama é
 * o Asaas, não um usuário logado. A autenticação é o header
 * `asaas-access-token` batendo com ASAAS_WEBHOOK_TOKEN.
 *
 * Sem BelongsToWorkspace ativo aqui: não há usuário autenticado no request,
 * então o global scope de Subscription/SubscriptionPayment não filtra nada
 * — o tenant certo vem do próprio gateway_subscription_id do payload, nunca
 * de sessão.
 */
class AsaasWebhookController extends Controller
{
    public function handle(Request $request): Response
    {
        if (! hash_equals((string) config('billing.asaas.webhook_token'), (string) $request->header('asaas-access-token'))) {
            abort(401);
        }

        $payload = $request->all();
        $eventType = (string) ($payload['event'] ?? '');
        $payment = $payload['payment'] ?? null;

        if ($eventType === '' || ! is_array($payment) || ! isset($payment['id'])) {
            // Nada reconhecível — confirma recebimento sem processar, para o
            // Asaas não ficar retentando um payload que nunca vai servir.
            return response()->noContent();
        }

        // Idempotência: o mesmo evento+pagamento+status já visto bate no
        // índice único e a criação falha — reentrega do webhook não
        // reprocessa nada. O bloco existe só para a exceção esperada.
        try {
            $event = BillingWebhookEvent::query()->create([
                'idempotency_key' => hash('sha256', $eventType.'|'.$payment['id'].'|'.($payment['status'] ?? '')),
                'event_type' => $eventType,
                'payload' => $payload,
            ]);
        } catch (QueryException) {
            return response()->noContent();
        }

        $this->applyPayment($eventType, $payment);

        $event->update(['processed_at' => now()]);

        return response()->noContent();
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function applyPayment(string $eventType, array $payment): void
    {
        $status = AsaasPaymentEventMapper::statusFor($eventType);

        if ($status === null) {
            return;
        }

        $subscription = Subscription::query()
            ->where('gateway_subscription_id', $payment['subscription'] ?? null)
            ->first();

        if ($subscription === null) {
            Log::warning('Webhook do Asaas para uma assinatura que o Juris não conhece.', [
                'gateway_subscription_id' => $payment['subscription'] ?? null,
            ]);

            return;
        }

        $attributes = [
            'subscription_id' => $subscription->id,
            'gateway_payment_id' => $payment['id'],
            'status' => $status,
            'amount_cents' => (int) round(((float) ($payment['value'] ?? 0)) * 100),
            'due_date' => $payment['dueDate'] ?? now()->toDateString(),
            'paid_at' => $status->value === 'confirmed' ? ($payment['paymentDate'] ?? now()) : null,
            'raw_payload' => $payment,
        ];

        $existing = SubscriptionPayment::query()->where('gateway_payment_id', $payment['id'])->first();

        if ($existing !== null) {
            $existing->update($attributes);

            return;
        }

        $new = new SubscriptionPayment($attributes);
        $new->workspace()->associate($subscription->workspace);
        $new->save();
    }
}
