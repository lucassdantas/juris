<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_entries', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->foreignUuid('process_id')->constrained('processes')->cascadeOnDelete();
        $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
        $table->enum('type', ['receita', 'despesa']);
        $table->string('subtype'); // vali $dated in app
        $table->string('description');
        $table->bigInteger('amount');
        $table->$date('due_ $date');
        $table->$dateTime('paid_at')->nullable();
        $table->enum('payment_ $method', ['pix', 'ted', 'boleto', 'dinheiro', 'cartao', 'outros'])->nullable();
        $table->enum('status', ['pendente', 'pago', 'atrasado'])->default('pendente');
        $table->integer('installment_number')->nullable();
        $table->integer('total_ installments')->nullable();
        $table->foreignUuid('parent_entry_id')->nullable()->constrained('financial_entries')->nullOnDelete();
        $table->foreignUuid('created_by')->constrained('users');
        $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_entries');
    }
};
