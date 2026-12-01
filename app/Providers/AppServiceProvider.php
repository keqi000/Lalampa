<?php

namespace App\Providers;

use App\Models\Arsip;
use App\Models\Laporan;
use App\Models\Panduan;
use App\Models\User;
use App\Policies\ArsipPolicy;
use App\Policies\LaporanPolicy;
use App\Policies\PanduanPolicy;
use App\Policies\UserPolicy;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::useTailwind();

        Gate::policy(Arsip::class, ArsipPolicy::class);
        Gate::policy(Panduan::class, PanduanPolicy::class);
        Gate::policy(Laporan::class, LaporanPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}
