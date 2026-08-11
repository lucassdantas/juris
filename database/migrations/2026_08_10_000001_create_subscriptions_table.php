<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            // Um workspace tem no máximo uma assinatura — trocar de plano
            // atualiza a linha, nunca cria outra.
            $table->foreignId('workspace_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('plan');
            $table->unsignedInteger('seats');
            $table->string('gateway_customer_id')->nullable();
            // Nulo até o primeiro checkout: SyncSubscriptionSeats só chama o
            // gateway depois que a linha tem uma assinatura de verdade lá.
            $table->string('gateway_subscription_id')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();

            $table->index('gateway_subscription_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
