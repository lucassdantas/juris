<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Fake data must never reach production, no matter who runs the command.
        if (app()->environment('production')) {
            $this->command->warn('DemoSeeder ignorado em produção.');

            return;
        }

        $this->call(DemoSeeder::class);
    }
}
