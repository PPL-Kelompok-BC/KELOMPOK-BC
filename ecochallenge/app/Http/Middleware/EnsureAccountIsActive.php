<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Ambil ulang data akun langsung dari database.
        $freshUser = $user?->fresh();

        // Jika akun sudah nonaktif, akhiri sesi pengguna memakai alur logout yang sama (PBI-04).
        if ($user && (! $freshUser || ! $freshUser->is_active)) {
            return app(AuthenticatedSessionController::class)->destroy($request)
                ->withErrors([
                    'email' => 'Akun Anda dinonaktifkan, hubungi admin',
                ]);
        }

        return $next($request);
    }
}
