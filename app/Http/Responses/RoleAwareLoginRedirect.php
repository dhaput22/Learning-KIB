<?php

namespace App\Http\Responses;

use App\Support\StudentAccess;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tujuan setelah login dari halaman /login (satu-satunya halaman login):
 * - admin & guru → panel /admin (atau halaman /admin yang tadi dituju), dimuat penuh;
 * - siswa → halaman yang tadi dituju, atau Beranda. Siswa tidak pernah dikirim ke /admin.
 */
class RoleAwareLoginRedirect
{
    public static function for(Request $request): Response
    {
        $intended = self::sameSitePath($request->session()->pull('url.intended'));
        $toAdmin = $intended !== null && ($intended === '/admin' || str_starts_with($intended, '/admin/'));

        if (StudentAccess::isStaff($request->user())) {
            // Panel Filament bukan halaman Inertia: paksa muat penuh supaya tidak tampil sebagai pop-up.
            return Inertia::location(url($toAdmin ? $intended : '/admin'));
        }

        return redirect()->to($intended !== null && ! $toAdmin ? $intended : route('dashboard'));
    }

    /** Ambil path + query dari URL tujuan, hanya jika menuju situs ini sendiri. */
    private static function sameSitePath(mixed $url): ?string
    {
        if (! is_string($url) || $url === '' || ! str_starts_with($url, url('/'))) {
            return null;
        }

        $parts = parse_url($url);
        $path = '/'.ltrim($parts['path'] ?? '/', '/');

        return isset($parts['query']) ? "{$path}?{$parts['query']}" : $path;
    }
}
