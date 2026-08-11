<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            // Denormalizado de propósito, mesmo raciocínio de
            // financial_installments: escopa por tenant sem join e mantém o
            // global scope funcionando sozinho.
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            // Chave de idempotência por cobrança: o mesmo id nunca gera uma
            // segunda linha, mesmo com reentrega do webhook.
            $table->string('gateway_payment_id')->unique();
            $table->string('status');
            $table->bigInteger('amount_cents');
            $table->date('due_date');
            $table->timestamp('paid_at')->nullable();
            // Payload cru do Asaas — depuração e auditoria sem depender de
            // reconsultar a API deles.
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'created_at']);
            $table->index(['subscription_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
    }
};
