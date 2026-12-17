<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\Request;

class AdminAuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if (AuthService::current()) {
            return redirect('/admin');
        }
        $callback = $request->query('callbackUrl', '/admin');

        return view('admin.login', ['callbackUrl' => $callback]);
    }

    public function login(Request $request)
    {
        $identifier = trim((string) $request->input('identifier', ''));
        $password = (string) $request->input('password', '');
        $callback = $request->input('callbackUrl', '/admin');
        if (! is_string($callback) || ! str_starts_with($callback, '/') || str_starts_with($callback, '//')) {
            $callback = '/admin';
        }

        if ($identifier === '') {
            return back()->withInput()->with('error', 'NIP atau Email ASN resmi wajib diisi.');
        }
        $result = AuthService::loginWithSecurity($identifier, $password, (string) ($request->ip() ?? 'unknown'));
        if ($result['status'] === 'locked') {
            return back()->withInput()->with('error', "Terlalu banyak percobaan login. Coba lagi dalam {$result['retryAfterSeconds']} detik.");
        }
        if ($result['status'] !== 'ok') {
            return back()->withInput()->with('error', 'Kredensial tidak ditemukan. Pastikan NIP/Email dan Kata Sandi sesuai.');
        }

        return redirect($callback);
    }

    public function logout(Request $request)
    {
        AuthService::logout($request->ip());

        return redirect('/admin/login');
    }
}
