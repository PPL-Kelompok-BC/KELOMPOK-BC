<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Ambil ulang data akun langsung dari database.
        $freshUser = $user?->fresh();

        // Jika akun sudah nonaktif, akhiri sesi pengguna.
        if ($user && (! $freshUser || ! $freshUser->is_active)) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors([
                    'email' => 'Akun Anda dinonaktifkan, hubungi admin',
                ]);
        }

        return $next($request);
    }
}
