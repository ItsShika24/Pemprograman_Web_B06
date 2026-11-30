<?php

namespace App\Http\Controllers;

use App\Models\User;

abstract class Controller
{
    /**
     * Memastikan auth guard tersinkronisasi jika menggunakan demo switcher (khusus local/testing).
     */
    protected function syncAuthUser(): ?User
    {
        if (app()->environment(['local', 'testing']) && ! auth()->check() && session()->has('demo_role')) {
            $demoUser = User::where('role', session('demo_role'))->first();
            if ($demoUser) {
                auth()->login($demoUser);
            }
        }

        return auth()->user();
    }
}
