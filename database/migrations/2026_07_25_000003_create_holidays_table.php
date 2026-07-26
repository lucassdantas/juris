<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            // Only what varies from office to office lives here: state and
            // municipal holidays and the local court's suspension portarias.
            // National holidays are computed in code (NationalHolidays), so
            // there is no yearly seed to keep alive and no row to forget.
            $table->date('date');
            $table->string('name');
            $table->string('scope');
            // Fixed-date holidays (city anniversary, state date) repeat every
            // year; the provider expands them for whichever years it needs.
            $table->boolean('recurs_annually')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // One holiday per day per workspace: two entries for the same date
            // would say nothing new and would double the row in the listing.
            $table->unique(['workspace_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
