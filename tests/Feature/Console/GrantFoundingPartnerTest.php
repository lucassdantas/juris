<?php

use App\Models\Workspace;

test('marca o workspace como piloto gratuito pelo uuid', function () {
    $workspace = Workspace::factory()->create(['is_founding_partner' => false]);

    $this->artisan('workspace:grant-founding-partner', ['workspace' => $workspace->uuid])
        ->assertExitCode(0);

    expect($workspace->fresh()->is_founding_partner)->toBeTrue();
});

test('marca o workspace como piloto gratuito pelo id', function () {
    $workspace = Workspace::factory()->create(['is_founding_partner' => false]);

    $this->artisan('workspace:grant-founding-partner', ['workspace' => (string) $workspace->id])
        ->assertExitCode(0);

    expect($workspace->fresh()->is_founding_partner)->toBeTrue();
});

test('workspace inexistente falha sem quebrar', function () {
    $this->artisan('workspace:grant-founding-partner', ['workspace' => 'não-existe'])
        ->assertExitCode(1);
});

test('já sendo piloto, é idempotente', function () {
    $workspace = Workspace::factory()->create(['is_founding_partner' => true]);

    $this->artisan('workspace:grant-founding-partner', ['workspace' => $workspace->uuid])
        ->assertExitCode(0);

    expect($workspace->fresh()->is_founding_partner)->toBeTrue();
});
