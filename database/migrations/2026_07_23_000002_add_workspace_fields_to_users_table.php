<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique()->after('id');
            $table->foreignId('workspace_id')->nullable()->after('uuid')
                ->constrained()->cascadeOnDelete();
            $table->string('role')->default('admin')->after('email');
            $table->string('oab_number')->nullable()->after('role');
            $table->boolean('is_staff')->default(false)->after('oab_number');
            $table->timestamp('last_login_at')->nullable();

            $table->index(['workspace_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('workspace_id');
            $table->dropColumn(['uuid', 'role', 'oab_number', 'is_staff', 'last_login_at']);
        });
    }
};
