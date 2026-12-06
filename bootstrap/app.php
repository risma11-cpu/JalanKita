<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
        ]);

        // Pengguna yang sudah login dan membuka halaman tamu diarahkan ke dashboard.
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Formulir kedaluwarsa (419): tampilkan pesan, bukan layar "Page Expired".
        $exceptions->respond(function (Response $response) {
            if ($response->getStatusCode() !== 419) {
                return $response;
            }

            $user = auth()->user();

            // Akun di browser bisa sudah berganti, jadi arahkan sesuai akun yang aktif sekarang.
            $redirect = match (true) {
                ! $user && ! request()->is('daftar') => redirect()->route('login'),
                $user?->isAdmin() && request()->is('warga/*') => redirect()->route('admin.dashboard'),
                $user && ! $user->isAdmin() && request()->is('admin/*') => redirect()->route('warga.dashboard'),
                default => back(),
            };

            return $redirect->withErrors([
                'sesi' => 'Halaman sudah kedaluwarsa, jadi perubahan belum tersimpan. Silakan ulangi.',
            ]);
        });
    })->create();