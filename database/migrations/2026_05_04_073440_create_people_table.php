<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
        $table->string('name');
        $table->string('cpf_cnpj');
        $table->enum('type', ['pf', 'pj']);
        $table->string('email')->nullable();
        $table->string('phone')->nullable();
        $table->string('whatsapp')->nullable();
        $table->string('rg')->nullable();
        $table->$date('birth_ $date')->nullable();
        $table->string('profession')->nullable();
        $table->string('nationality')->nullable();
        $table->string('address_zip')->nullable();
        $table->string('address_street')->nullable();
        $table->string('address_number')->nullable();
        $table->string('address_complement')->nullable();
        $table->string('address_neighborhood')->nullable();
        $table->string('address_city')->nullable();
        $table->string('address_state')->nullable();
        $table->string('bank_name')->nullable();
        $table->string('bank_agency')->nullable();
        $table->string('bank_account')->nullable();
        $table->text('notes')->nullable();
        $table->foreignUuid('created_by')->constrained('users');
        $table->timestamps();

        $table->index(['workspace_id', 'cpf_cnpj']);
        $table->index(['workspace_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
