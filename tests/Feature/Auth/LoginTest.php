<?php

// tests/Feature/Auth/LoginTest.php
namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_username_password(): void
    {
        $user = User::factory()->create([
            'username' => 'member01',
            'password' => 'Pass@123',
            'status'   => 'active',
        ]);

        $res = $this->post('/login', [
            'username' => 'member01',
            'password' => 'Pass@123',
        ]);

        $res->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'username' => 'inactive',
            'password' => 'Pass@123',
            'status'   => 'inactive',
        ]);

        $res = $this->post('/login', [
            'username' => 'inactive',
            'password' => 'Pass@123',
        ]);

        $res->assertSessionHasErrors();
        $this->assertGuest();
    }
}
