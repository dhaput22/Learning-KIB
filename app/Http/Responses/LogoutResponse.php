<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse as FilamentLogoutResponse;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LogoutResponse as FortifyLogoutResponse;

/** Logout dari halaman siswa maupun panel admin → kembali ke halaman login umum. */
class LogoutResponse implements FilamentLogoutResponse, FortifyLogoutResponse
{
    public function toResponse($request)
    {
        return $request->wantsJson()
            ? new JsonResponse('', 204)
            : redirect()->route('login');
    }
}
