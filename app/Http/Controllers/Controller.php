<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Redirect kembali dengan pesan error + daftar error validasi.
     *
     * Pesan dikirim sebagai TEKS (bukan HTML) dan dirender aman di
     * layouts/app.blade.php. Sebelumnya HTML dirakit di controller lalu
     * dicetak dengan {!! !!}, yang membuka celah XSS.
     */
    protected function failedValidation(Validator $validator, string $message): RedirectResponse
    {
        return redirect()->back()
            ->withInput()
            ->withErrors($validator)
            ->with('error', $message)
            ->with('error_list', $validator->errors()->all());
    }
}
