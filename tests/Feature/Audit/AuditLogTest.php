<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Workspace;

test('updating an audited model writes old and new values', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $workspace = $user->workspace;
    $oldName = $workspace->name;

    $workspace->update(['name' => 'Escritório Renomeado']);

    $log = AuditLog::query()
        ->where('action', 'workspace.updated')
        ->where('auditable_id', $workspace->id)
        ->firstOrFail();

    expect($log->old_values)->toBe(['name' => $oldName])
        ->and($log->new_values)->toBe(['name' => 'Escritório Renomeado'])
        ->and($log->user_id)->toBe($user->id)
        ->and($log->workspace_id)->toBe($workspace->id);
});

test('creating an audited model writes an audit row', function () {
    $workspace = Workspace::factory()->create();

    $log = AuditLog::query()
        ->where('action', 'workspace.created')
        ->where('auditable_id', $workspace->id)
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->new_values['name'])->toBe($workspace->name);
});

test('audit rows never contain password or hidden attributes', function () {
    $this->post('/register', [
        'name' => 'Teste Auditoria',
        'email' => 'auditoria@exemplo.com.br',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    AuditLog::all()->each(function (AuditLog $log) {
        $values = array_merge($log->old_values ?? [], $log->new_values ?? []);

        expect($values)->not->toHaveKeys(['password', 'remember_token']);
    });
});
