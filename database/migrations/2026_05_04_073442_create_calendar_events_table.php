<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
        $table->foreignUuid('process_id')->nullable()->constrained('processes')->cascadeOnDelete();
        $table->foreignUuid('process_event_id')->nullable()->constrained('process_events')->cascadeOnDelete();
        $table->string('title');
        $table->enum('type', ['audiencia', 'prazo', 'reuniao', 'compromisso', 'outros']);
        $table->$dateTime('start_ datetime');
        $table->$dateTime('end_ datetime');
        $table->boolean('all_day')->default(false);
        $table->string('location')->nullable();
        $table->text('description')->nullable();
        $table->jsonb('alert_before_ days')->nullable();
        $table->string('google_event_id')->nullable();
        $table->foreignUuid('created_by')->constrained('users');
        $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
