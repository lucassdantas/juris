<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            // Optional: a lembrete/reunião need not belong to a case.
            $table->foreignId('legal_case_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('title');
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            // Naive timestamps interpreted in America/Sao_Paulo by the domain
            // layer. Plain `timestamp` (not timestamptz) is deliberate: it
            // round-trips identically on SQLite (dev/CI) and Postgres (prod)
            // without depending on the DB session timezone, and the semáforo
            // state is always derived explicitly in SP — never stored.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            // Set when a prazo is fulfilled — a completed deadline stops coloring.
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('team_members')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['workspace_id', 'starts_at']);
            $table->index('legal_case_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
