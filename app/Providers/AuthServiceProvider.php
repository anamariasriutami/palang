<?php

namespace App\Providers;

use App\Models\Kh;
use App\Models\Kr;
use App\Models\Mahasiswa;
use App\Policies\KhsPolicy;
use App\Policies\KrsPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Mahasiswa::class => KrsPolicy::class,
        Kr::class => KrsPolicy::class,
        Kh::class => KhsPolicy::class,
    ];

    public function boot(): void {}
}
