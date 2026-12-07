<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_t01_user_can_register_with_unique_email_and_receives_public_id(): void
    {
        $response = $this->post('/register', [
            'name' => 'Nadia Putri',
            'email' => 'nadia@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'nadia@example.com')->first();
        $this->assertNotNull($user);
        $this->assertMatchesRegularExpression('/^TF-[A-Z0-9]{6}$/', $user->public_id);
    }

    public function test_t02_register_with_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'duplicate@example.com']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Another User',
            'email' => 'duplicate@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_user_can_login_view_profile_and_update_details(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'user@example.com',
        ]);

        $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee($user->public_id);

        $this->put(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => 'user@example.com',
        ])->assertRedirect(route('profile.edit'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
        ]);
    }
}
