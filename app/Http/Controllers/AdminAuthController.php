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
        $officer = AuthService::login($identifier, $password);
        if (! $officer) {
            return back()->withInput()->with('error', 'Kredensial tidak ditemukan. Pastikan NIP/Email dan Kata Sandi sesuai.');
        }

        return redirect($callback);
    }

    public function logout(Request $request)
    {
        AuthService::logout();

        return redirect('/admin/login');
    }
}
