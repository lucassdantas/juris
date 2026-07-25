<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('legal_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained()->restrictOnDelete();
            $table->string('role');
            $table->boolean('is_client')->default(false);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['legal_case_id', 'person_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_parties');
    }
};
