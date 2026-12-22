<?php

namespace Tests\Feature\Auth;

use App\Domain\Access\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_the_login_screen_opens(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_the_super_admin_signs_in_with_email_and_no_company_code_and_can_log_out(): void
    {
        $user = User::factory()->create(['role' => Role::SuperAdmin, 'company_id' => null]);

        $this->post('/login', ['login' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->assertGuest();
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $user = User::factory()->create(['role' => Role::SuperAdmin, 'company_id' => null]);

        $this->post('/login', ['login' => $user->email, 'password' => 'wrong']);
        $this->assertGuest();
    }
}
