<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('process_events', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->foreignUuid('process_id')->constrained('processes')->cascadeOnDelete();
        $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
        $table->enum('type', ['peticao', 'audiencia', 'despacho', 'sentenca', 'recurso', 'prazo', 'outros']);
        $table->string('title');
        $table->text('description')->nullable();
        $table->$dateTime('event_ $date');
        $table->boolean('generates_deadline')->default(false);
        $table->$date('deadline_date')->nullable();
        $table->boolean('creates_calendar_event')->default(false);
        $table->foreignUuid('created_by')->constrained('users');
        $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_events');
    }
};
