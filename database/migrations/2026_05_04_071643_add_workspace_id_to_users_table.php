<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
        $table->uuid('id')->change();
        $table->foreignUuid('workspace_id')->nullable()->after('id')->constrained('workspaces')->cascadeOnDelete();
        $table->enum('role', ['socio', 'advogado_senior', 'advogado', 'estagiario', 'administrativo'])->nullable()->after('password');
        $table->string('oab_number')->nullable()->after('role');
        $table->string('avatar_path')->nullable()->after('oab_number');
        $table->boolean('is_active')->default(true)->after('avatar_path');
        $table->timestamp('last_login_at')->nullable()->after('is_active');

        $table->index(['workspace_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
        $table->dropForeign(['workspace_id']);
        $table->dropColumn(['workspace_id', 'role', 'oab_number', 'avatar_path', 'is_active', 'last_login_at']);
        });
    }
};
