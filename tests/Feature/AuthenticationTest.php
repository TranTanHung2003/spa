<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_user_can_sign_in_and_sign_out(): void
    {
        User::factory()->create([
            'email' => 'spa@noh.com',
            'password' => 'previous-password',
        ]);
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'spa@noh.com')->firstOrFail();
        $this->assertSame(User::ROLE_APPOINTMENT_CREATOR, $user->role);
        $this->assertTrue(Hash::check('NOH.dng@23', $user->password));
        $fullAccessUser = User::query()->where('email', 'spm@noh.com')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $fullAccessUser->role);
        $this->assertTrue(Hash::check('NOH.NOH', $fullAccessUser->password));

        $response = $this->post('/login', [
            'email' => 'spa@noh.com',
            'password' => 'NOH.dng@23',
        ]);
        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->get('/')
            ->assertOk()
            ->assertSee('Elys Beauty')
            ->assertDontSee('Chat với hỗ trợ');
        $this->get('/chat-with-support')->assertNotFound();
        $this->get('/support')->assertNotFound();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_login_authenticates_an_existing_users_table_account(): void
    {
        $user = User::factory()->create([
            'email' => 'existing@example.com',
            'password' => 'account-password',
        ]);

        $response = $this->post('/login', [
            'email' => 'existing@example.com',
            'password' => 'account-password',
        ]);
        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_invalid_or_unknown_users_cannot_sign_in_or_create_accounts(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
            'password' => 'account-password',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'existing@example.com',
            'password' => 'wrong-password',
        ]);
        $response->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();

        $response = $this->from('/login')->post('/login', [
            'email' => 'missing@example.com',
            'password' => 'account-password',
        ]);
        $response->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_guests_are_redirected_to_login_for_application_pages(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->getJson('/api/data')->assertUnauthorized();
    }
}
