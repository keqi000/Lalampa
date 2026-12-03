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

    public function test_only_pembuat_can_open_document_creation_forms_and_submit_create_requests(): void
    {
        $creationRoutes = [
            ['create' => 'arsip.create', 'store' => 'arsip.store'],
            ['create' => 'panduan.create', 'store' => 'panduan.store'],
            ['create' => 'laporan.create', 'store' => 'laporan.store'],
        ];
        $nonCreators = User::whereIn('role', ['spi', 'kasubag', 'kepala_bpmp', 'admin'])->get();

        foreach ($nonCreators as $user) {
            foreach ($creationRoutes as $routes) {
                $this->actingAs($user)->get(route($routes['create']))->assertForbidden();
                $this->actingAs($user)->post(route($routes['store']))->assertForbidden();
            }
        }

        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.lampiran-types.index'))
            ->assertOk();

        $this->get(route('panduan.index'))
            ->assertOk()
            ->assertDontSee(route('panduan.create'), false);
        $this->get(route('laporan.index'))
            ->assertOk()
            ->assertDontSee(route('laporan.create'), false);
    }
}
