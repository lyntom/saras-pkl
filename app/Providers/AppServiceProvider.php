<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use App\Services\Wa\DummyWaGateway;
use App\Services\Wa\FonnteWaGateway;
use App\Services\Wa\WaGateway;
use Illuminate\Auth\Access\Response;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->bindWaGateway();
    }

    /**
     * Pilih implementasi WaGateway sesuai config('saras.wa.driver').
     *
     * Provider baru cukup ditambah sebagai case di sini + kelas driver-nya;
     * pemanggil (WaNotifier) tidak perlu berubah. Default aman: driver dummy.
     */
    private function bindWaGateway(): void
    {
        $this->app->bind(WaGateway::class, function () {
            return match (config('saras.wa.driver')) {
                'fonnte' => new FonnteWaGateway(
                    token: (string) config('saras.wa.token'),
                    endpoint: (string) config('saras.wa.endpoint'),
                    timeout: (int) config('saras.wa.timeout'),
                ),
                default => new DummyWaGateway,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->defineGates();
        $this->registerWaRateLimiter();
        // Release oleh rate limiter tidak dihitung sebagai kegagalan job WA.
        DevCommands::artisan('queue:listen --queue=wa,default --tries=0 --timeout=30', 'queue');
    }

    /**
     * Rate limiter untuk queue job WhatsApp — membatasi jumlah pesan per menit
     * agar tidak di-banned oleh provider (Fonnte, dll).
     */
    private function registerWaRateLimiter(): void
    {
        RateLimiter::for('wa', fn () => Limit::perMinute(
            (int) config('saras.wa.rate_limit_per_minute', 10)
        ));
    }

    /**
     * Gate otorisasi per kemampuan (capability), dipetakan ke role.
     * Dipakai di controller/Blade lewat @can / $user->can() / Gate::allows()
     * agar cek hak akses terbaca ekspresif dan terpusat di satu tempat.
     */
    private function defineGates(): void
    {
        // Kelola surat masuk/keluar & agenda -> Arsiparis & Admin.
        Gate::define('kelola-surat', fn (User $user) => $user->hasRole(Role::Arsiparis) || $user->hasRole(Role::Admin));

        // Akses "kotak masuk" disposisi -> Kepala Dinas s/d Staf (bukan Arsiparis maupun Admin).
        Gate::define('akses-disposisi', fn (User $user) => ! in_array($user->role, [Role::Arsiparis, Role::Admin], true));

        // Kelola akun pegawai -> HANYA ADMIN (Arsiparis TIDAK BISA mengelola akun).
        Gate::define('kelola-akun', fn (User $user) => $user->hasRole(Role::Admin));
        Gate::define('reset-kata-sandi', function (User $user, User $target) {
            if (! $user->hasRole(Role::Admin)) {
                return Response::deny('Hanya Admin yang boleh mereset kata sandi pegawai.');
            }
            if ($user->is($target) || $target->hasRole(Role::Admin)) {
                return Response::deny('Kata sandi akun Admin hanya dapat diubah melalui Profil sendiri atau console.');
            }

            return Response::allow();
        });
    }
}
