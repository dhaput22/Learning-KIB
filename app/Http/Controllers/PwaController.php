<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * sw.js & manifest.webmanifest dibangun Vite ke public/build, lalu disajikan dari root
 * supaya scope service worker mencakup seluruh situs ("/").
 */
class PwaController extends Controller
{
    public function serviceWorker(): BinaryFileResponse
    {
        return $this->serve('sw.js', 'application/javascript; charset=utf-8');
    }

    public function manifest(): BinaryFileResponse
    {
        return $this->serve('manifest.webmanifest', 'application/manifest+json');
    }

    private function serve(string $name, string $type): BinaryFileResponse
    {
        $path = public_path('build/'.$name);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $type,
            'Service-Worker-Allowed' => '/',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
