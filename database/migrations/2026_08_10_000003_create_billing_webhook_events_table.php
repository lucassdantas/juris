<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Global, sem workspace_id: o webhook chega antes de o payload ser
        // decodificado, então o tenant só é conhecido depois de resolver a
        // assinatura pelo externalReference — ver AsaasWebhookController.
        Schema::create('billing_webhook_events', function (Blueprint $table) {
            $table->id();
            // Hash do id do evento (quando o Asaas manda um) ou de
            // evento+payment id+status — a mesma entrega reprocessada duas
            // vezes bate na mesma linha e é ignorada.
            $table->string('idempotency_key')->unique();
            $table->string('event_type');
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_webhook_events');
    }
};
