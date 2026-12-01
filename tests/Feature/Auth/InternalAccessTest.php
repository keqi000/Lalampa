<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternalAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_login_from_internal_pages(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/arsip')->assertRedirect(route('login'));
        $this->get('/panduan')->assertRedirect(route('login'));
        $this->get('/laporan')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_active_user_can_login_and_inactive_user_is_rejected(): void
    {
        $this->post('/login', [
            'email' => 'staf@bpmp.go.id',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->post('/logout')->assertRedirect(route('login'));

        $user = User::where('email', 'staf@bpmp.go.id')->firstOrFail();
        $user->update(['is_active' => false]);

        $this->post('/login', [
            'email' => 'staf@bpmp.go.id',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_non_admin_cannot_access_admin_panel(): void
    {
        $pembuat = User::where('role', 'pembuat')->firstOrFail();

        $this->actingAs($pembuat)
            ->get('/admin')
            ->assertForbidden();
    }
}
