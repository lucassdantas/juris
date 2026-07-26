<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            // Optional: a template or a loose document need not belong to a case.
            $table->foreignId('legal_case_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            // A template is a document meant to be copied into cases (design 2d).
            $table->boolean('is_template')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            // Legal evidence is archived, never really gone.
            $table->softDeletes();

            $table->index(['workspace_id', 'created_at']);
            $table->index(['workspace_id', 'is_template']);
            $table->index('legal_case_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
