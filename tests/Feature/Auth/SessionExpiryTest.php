<?php

namespace Tests\Feature\Auth;

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SessionExpiryTest extends TestCase
{
    public function test_expired_csrf_session_redirects_to_login_with_a_message(): void
    {
        Route::get('/__tests/session-expired', function () {
            throw new TokenMismatchException('CSRF token mismatch.');
        })->middleware('web');

        $this->get('/__tests/session-expired')
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Sesi Anda telah berakhir atau tidak valid. Silakan masuk kembali.');
    }

    public function test_expired_authentication_request_returns_unauthorized_for_ajax_clients(): void
    {
        $this->getJson(route('dashboard'))
            ->assertUnauthorized();
    }
}
