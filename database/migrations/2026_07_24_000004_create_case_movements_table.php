<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('legal_case_id')->constrained()->cascadeOnDelete();
            $table->date('occurred_on');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('source')->default('manual');
            // Dedupe de andamentos trazidos pela API do tribunal (Fase 9).
            $table->string('external_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['legal_case_id', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_movements');
    }
};
