<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\PreventAuthenticatedBackHistory;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai header reverse proxy / Cloudflare (X-Forwarded-For, X-Forwarded-Proto, dll.)
        // agar HTTPS dikenali dengan benar saat deployment di production.
        $middleware->trustProxies(at: '*');

        // Pasang header anti-cache (no-store, no-cache, must-revalidate) pada semua halaman privat
        // dan halaman yang diakses saat sesi login aktif agar tidak bisa dibuka kembali via Back/Forward setelah logout.
        $middleware->web(append: [
            PreventAuthenticatedBackHistory::class,
        ]);

        $middleware->alias([
            'nocache' => PreventAuthenticatedBackHistory::class,
            'admin' => EnsureUserIsAdmin::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin*')) {
                session()->flash('error', 'Silakan masuk sebagai Admin terlebih dahulu untuk mengakses Panel Admin.');
            } elseif ($request->is('wishlist*')) {
                session()->flash('error', 'Silakan masuk terlebih dahulu untuk mengakses dan menyimpan barang ke Wishlist.');
            } elseif ($request->is('chat*') || $request->is('barang/*/chat*')) {
                session()->flash('error', 'Silakan masuk terlebih dahulu untuk menghubungi penjual atau membuka Room Chat.');
            } elseif ($request->is('profil*') || $request->is('barang/tambah*') || $request->is('barang/*/edit*') || $request->is('barang/*/laporkan*')) {
                session()->flash('error', 'Silakan masuk terlebih dahulu untuk melanjutkan tindakan tersebut.');
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
