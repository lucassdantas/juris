<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->foreignUuid('process_id')->constrained('processes')->cascadeOnDelete();
        $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
        $table->foreignUuid('process_event_id')->nullable()->constrained('process_events')->nullOnDelete();
        $table->string('name');
        $table->string('file_path');
        $table->string('file_disk')->default('local');
        $table->string('file_type');
        $table->bigInteger('file_size');
        $table->enum('category', ['peticao', 'contrato', 'ata_audiencia', 'sentenca', 'recurso', 'outros']);
        $table->string('folder')->nullable();
        $table->jsonb('tags')->nullable();
        $table->integer('version')->default(1);
        $table->foreignUuid('uploaded_by')->constrained('users');
        $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
