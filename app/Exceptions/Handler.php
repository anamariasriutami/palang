<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        /*
         * Foreign key RESTRICT melindungi data akademik (lihat migration
         * protect_academic_foreign_keys). Jika admin menghapus data yang masih
         * dipakai (mis. prodi yang masih punya mahasiswa), tampilkan pesan yang
         * jelas, bukan halaman error 500.
         * MySQL/MariaDB error 1451 = "Cannot delete or update a parent row".
         */
        $this->renderable(function (QueryException $e, Request $request) {
            if (($e->errorInfo[1] ?? null) !== 1451) {
                return null;
            }

            $message = 'Data tidak dapat dihapus karena masih digunakan oleh data lain.';

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 409);
            }

            return redirect()->back()->with('error', $message);
        });
    }
}
