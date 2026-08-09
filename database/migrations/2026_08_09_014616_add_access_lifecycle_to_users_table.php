<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Estado de acesso da Fase 6, derivado (nunca lido diretamente pela UI):
     * "sem acesso"/"pendente"/"ativo"/"desativado" saem de cruzar
     * team_members.user_id, users.email_verified_at e users.deactivated_at.
     * Ver App\Support\Team\TeamMemberStatusCalculator.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('invited_at')->nullable()->after('last_login_at');
            $table->foreignId('invited_by')->nullable()->after('invited_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('deactivated_at')->nullable()->after('invited_by');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invited_by');
            $table->dropColumn(['invited_at', 'deactivated_at']);
        });
    }
};
