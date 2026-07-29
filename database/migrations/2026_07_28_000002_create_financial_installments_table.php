<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_installments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            // Denormalized on purpose, same reasoning as document_versions: lets
            // the dashboard and the CSV export scope by tenant without joining
            // financial_entries, and keeps the global scope working on its own.
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('financial_entry_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            // Bare 'Y-m-d' string, deliberately not an Eloquent date cast — same
            // reasoning as Holiday::date(): a DATE column must not gain a time
            // component that Postgres and SQLite would disagree about.
            $table->date('due_date');
            $table->bigInteger('amount_cents');
            // Both null until paid. Kept separate from amount_cents so a partial
            // payment or a late fee doesn't overwrite what was actually contracted.
            $table->timestamp('paid_at')->nullable();
            $table->bigInteger('paid_amount_cents')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['financial_entry_id', 'number']);
            $table->index(['workspace_id', 'due_date']);
            $table->index(['workspace_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_installments');
    }
};
