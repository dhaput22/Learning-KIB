<?php

namespace App\Http\Middleware;

use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Seperti middleware bawaan Filament, tapi siswa yang membuka /admin
 * (mis. lewat redirect "intended" setelah login) dialihkan ke Beranda, bukan 403.
 */
class AuthenticatePanel extends Authenticate
{
    protected function authenticate($request, array $guards): void
    {
        $user = Filament::auth()->user();

        if ($user instanceof FilamentUser && ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            throw new HttpResponseException(redirect()->route('dashboard'));
        }

        parent::authenticate($request, $guards);
    }
}
