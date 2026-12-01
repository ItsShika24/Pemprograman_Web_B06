<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Di Laravel 12, Event Discovery aktif secara otomatis.

        // MINGGU 11: Cegah N+1 Query secara global di lingkungan lokal/pengujian
        Model::preventLazyLoading(! app()->isProduction());

        // MINGGU 15: Pindahkan query profil & notifikasi header ke View Composer agar Blade bersih
        View::composer('components.layout', function (ViewInstance $view): void {
            $headerUser = auth()->user();

            if (! $headerUser && app()->environment(['local', 'testing']) && session()->has('demo_role')) {
                $demoEmails = [
                    'admin' => 'admin@kampuslms.test',
                    'dosen' => 'dosen@kampuslms.test',
                    'mahasiswa' => 'mahasiswa@kampuslms.test',
                ];

                $demoRole = session('demo_role', 'mahasiswa');

                $headerUser = User::where(
                    'email',
                    $demoEmails[$demoRole] ?? $demoEmails['mahasiswa']
                )->first();
            } else {
                $demoRole = $headerUser?->role ?? 'guest';
            }

            $unreadNotifCount = 0;
            $recentNotifications = collect();

            if (auth()->check() && $headerUser) {
                $unreadNotifCount = $headerUser->unreadNotifications()->count();
                $recentNotifications = $headerUser->notifications()->latest()->take(5)->get();
            }

            $view->with([
                'headerUser' => $headerUser,
                'demoRole' => $demoRole,
                'unreadNotifCount' => $unreadNotifCount,
                'recentNotifications' => $recentNotifications,
            ]);
        });
    }
}
