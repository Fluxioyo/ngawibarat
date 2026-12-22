<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SusAdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sus.admin_password_hash' => Hash::make('correct-test-password')]);
    }

    public function test_results_require_admin_authentication(): void
    {
        $this->get('/admin/sus')
            ->assertRedirect('/admin/sus/login');
    }

    public function test_invalid_credentials_do_not_authenticate(): void
    {
        $this->from('/admin/sus/login')
            ->post('/admin/sus/login', ['password' => 'wrong-password'])
            ->assertRedirect('/admin/sus/login')
            ->assertSessionHasErrors('password');

        $this->assertFalse(session('sus_admin_authenticated', false));
    }

    public function test_successful_login_regenerates_session_id(): void
    {
        $this->get('/admin/sus/login')->assertOk();
        $oldSessionId = session()->getId();

        $this->post('/admin/sus/login', ['password' => 'correct-test-password'])
            ->assertRedirect('/admin/sus');

        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertTrue(session('sus_admin_authenticated', false));
    }

    public function test_logout_invalidates_session_and_regenerates_csrf_token(): void
    {
        $this->withSession(['sus_admin_authenticated' => true]);
        $oldToken = session()->token();

        $this->post('/admin/sus/logout')
            ->assertRedirect('/admin/sus/login');

        $this->assertFalse(session('sus_admin_authenticated', false));
        $this->assertNotSame($oldToken, session()->token());
        $this->get('/admin/sus')->assertRedirect('/admin/sus/login');
    }

    public function test_login_is_throttled_after_invalid_attempts(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post('/admin/sus/login', ['password' => 'wrong-password'])
                ->assertStatus(302);
        }

        $this->post('/admin/sus/login', ['password' => 'wrong-password'])
            ->assertStatus(429);
    }

    public function test_missing_hash_configuration_rejects_login(): void
    {
        config(['sus.admin_password_hash' => null]);

        $this->from('/admin/sus/login')
            ->post('/admin/sus/login', ['password' => 'any-password'])
            ->assertRedirect('/admin/sus/login')
            ->assertSessionHasErrors('password');
    }
}
