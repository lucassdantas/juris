<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_creates_workspace_with_user_as_admin()
    {
        $this->post('/register', [
            'name' => 'Marina Costa',
            'workspace_name' => 'Costa & Lemos Advogados',
            'email' => 'marina@costalemos.adv.br',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $user = User::where('email', 'marina@costalemos.adv.br')->firstOrFail();

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertNotNull($user->workspace_id);
        $this->assertSame('Costa & Lemos Advogados', $user->workspace->name);
        $this->assertNotNull($user->uuid);
    }

    public function test_registration_without_workspace_name_uses_default()
    {
        $this->post('/register', [
            'name' => 'Paulo Lemos',
            'email' => 'paulo@exemplo.com.br',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $user = User::where('email', 'paulo@exemplo.com.br')->firstOrFail();

        $this->assertSame('Escritório de Paulo Lemos', $user->workspace->name);
    }
}
