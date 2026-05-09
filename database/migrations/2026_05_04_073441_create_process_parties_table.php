<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_parties', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->foreignUuid('process_id')->constrained('processes')->cascadeOnDelete();
        $table->foreignUuid('person_id')->constrained('people')->cascadeOnDelete();
        $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
        $table->enum('role', ['autor', 'reu', 'advogado_adverso', 'testemunha', 'perito', 'outro']);
        $table->text('notes')->nullable();
        $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_parties');
    }
};
