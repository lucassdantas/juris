<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processes', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
        $table->string('number');
        $table->enum('type', ['civil', 'criminal', 'trabalhista', 'tributario', 'previdenciario', 'familia', 'empresarial', 'outros']);
        $table->enum('status', ['ativo', 'suspenso', 'encerrado', 'arquivado', 'ganho', 'perdido']);
        $table->enum('urgency_level', ['critico', 'atencao', 'ok']);
        $table->foreignUuid('category_id')->nullable()->constrained('categories')->nullOnDelete();
        $table->foreignUuid('court_id')->nullable()->constrained('courts')->nullOnDelete();
        $table->foreignUuid('responsible_user_id')->constrained('users');
        $table->$date('citation_date')->nullable();
        $table->$date('deadline_date')->nullable();
        $table->bigInteger('action_value')->nullable();
        $table->text('description')->nullable();
        $table->text('internal_notes')->nullable();
        $table->foreignUuid('created_by')->constrained('users');
        $table->timestamps();
        $table->softDeletes();

        $table->unique(['workspace_id', 'number']);
        $table->index(['workspace_id', 'status']);
        $table->index(['workspace_id', 'deadline_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processes');
    }
};
