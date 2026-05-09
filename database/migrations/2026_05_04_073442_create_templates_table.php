<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('templates', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
        $table->string('name');
        $table->string('category');
        $table->text('content');
        $table->jsonb('variables')->nullable();
        $table->foreignUuid('created_by')->constrained('users');
        $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('templates');
    }
};
