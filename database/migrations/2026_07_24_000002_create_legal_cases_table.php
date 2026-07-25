<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_cases', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            // Digits only; the Cnj value object owns formatting and validation.
            // Null = caso pré-processual, que pode ganhar CNJ depois sem perder histórico.
            $table->string('cnj_number', 20)->nullable();
            $table->string('status')->default('active');
            $table->string('phase');
            $table->string('area');
            $table->string('area_detail')->nullable();
            $table->string('court')->nullable();
            $table->bigInteger('claim_amount_cents')->nullable();
            // Perder o vínculo de responsável/cliente é perigoso — nunca em cascata.
            $table->foreignId('responsible_id')->nullable()->constrained('team_members')->restrictOnDelete();
            $table->foreignId('client_id')->constrained('people')->restrictOnDelete();
            $table->text('description')->nullable();
            $table->boolean('monitoring_enabled')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['workspace_id', 'cnj_number']);
            $table->index(['workspace_id', 'status']);
            $table->index(['workspace_id', 'responsible_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_cases');
    }
};
