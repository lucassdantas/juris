<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
        $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
        $table->string('action');
        $table->string('entity_type');
        $table->uuid('entity_id');
        $table->jsonb('old_data')->nullable();
        $table->jsonb('new_data')->nullable();
        $table->string('ip_address', 45)->nullable();
        $table->text('user_agent')->nullable();
        $table->timestamps();

        $table->index(['workspace_id', 'entity_type', 'entity_id']);
        $table->index(['workspace_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
