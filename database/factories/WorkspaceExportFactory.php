<?php

namespace Database\Factories;

use App\Enums\WorkspaceExportStatus;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceExport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkspaceExport>
 */
class WorkspaceExportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'requested_by' => User::factory(),
            'status' => WorkspaceExportStatus::Queued,
            'disk' => null,
            'path' => null,
            'size_bytes' => null,
            'error' => null,
            'expires_at' => null,
        ];
    }

    public function ready(): static
    {
        return $this->state(fn () => [
            'status' => WorkspaceExportStatus::Ready,
            'disk' => 'exports',
            'path' => 'fake/'.fake()->uuid().'.zip',
            'size_bytes' => fake()->numberBetween(1_000, 5_000_000),
            'expires_at' => now()->addHours(72),
        ]);
    }

    public function expired(): static
    {
        return $this->ready()->state(fn () => ['expires_at' => now()->subHour()]);
    }

    public function failed(string $error = 'Falha ao gerar o arquivo.'): static
    {
        return $this->state(fn () => ['status' => WorkspaceExportStatus::Failed, 'error' => $error]);
    }
}
