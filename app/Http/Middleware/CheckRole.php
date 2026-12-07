<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi route berdasarkan role, sekaligus memastikan akun dosen/mahasiswa
 * memiliki data profil. Tanpa pengecekan ini, akun ber-role "mahasiswa" yang
 * tidak punya baris di tabel mahasiswas akan menyebabkan error 500 di halaman
 * KRS/KHS (Auth::user()->mahasiswa bernilai null).
 */
class CheckRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->route('login');
        }

        if ($user->role !== $role) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        if ($user->status === 'nonaktif') {
            abort(403, 'Akun Anda dinonaktifkan. Hubungi admin akademik.');
        }

        $profileMissing = match ($role) {
            'mahasiswa' => $user->mahasiswa === null,
            'dosen' => ! $user->dosens()->exists(),
            default => false,
        };

        if ($profileMissing) {
            abort(403, 'Profil akademik akun Anda belum dibuat. Hubungi admin akademik.');
        }

        return $next($request);
    }
}
