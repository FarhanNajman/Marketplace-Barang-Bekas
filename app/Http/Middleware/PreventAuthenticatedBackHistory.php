<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PreventAuthenticatedBackHistory
{
    /**
     * Cegah browser menyimpan cache halaman privat (atau halaman yang dirender saat pengguna sedang login)
     * sehingga tombol Back dan Forward browser tidak dapat menampilkan kembali halaman privat setelah logout.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $wasAuthenticatedBefore = Auth::check();

        // Jika akun pengguna dinonaktifkan oleh admin saat sesi masih aktif, paksa keluar segera
        if ($wasAuthenticatedBefore && Auth::user() && ! Auth::user()->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', 'Akun Anda telah dinonaktifkan oleh admin. Silakan hubungi tim BARANTAU.');
        }

        $response = $next($request);

        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return $response;
        }

        $isPrivateRoute = $request->routeIs(
            'admin.*',
            'barang.create',
            'barang.store',
            'barang.edit',
            'barang.update',
            'barang.update-status',
            'barang.destroy',
            'chat.*',
            'webpush.*',
            'wishlist.*',
            'profil.edit',
            'profil.update',
            'profil.saya',
            'logout',
            'login',
            'register*'
        );

        if ($wasAuthenticatedBefore || Auth::check() || $isPrivateRoute) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        }

        return $response;
    }
}
