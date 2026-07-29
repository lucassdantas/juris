<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            // Optional: an office expense (rent, software) need not belong to a case.
            $table->foreignId('legal_case_id')->nullable()->constrained()->cascadeOnDelete();
            // Who is billed — the client. Null for an internal expense.
            $table->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete();
            $table->string('type');
            $table->text('description')->nullable();
            // Always centavos (CLAUDE.md rule 2) — the sum of the installments
            // below is guaranteed to equal this exactly (Money::allocate).
            $table->bigInteger('total_cents');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            // A lançamento may be evidence in a fee dispute — archived, not erased.
            $table->softDeletes();

            $table->index(['workspace_id', 'created_at']);
            $table->index('legal_case_id');
            $table->index('person_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_entries');
    }
};
