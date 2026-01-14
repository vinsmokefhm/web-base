<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'employee_id' => 'required|string',
            'password' => 'required|string',
        ]);

        // ❌ Login gagal → JANGAN log
        if (!Auth::attempt($credentials)) {
            return back()->withErrors([
                'employee_id' => 'NIK atau password salah.',
            ])->onlyInput('employee_id');
        }

        // ✅ Login berhasil
        $request->session()->regenerate();

        // ✅ AUDIT LOG LOGIN
        app(AuditService::class)->log(
            auth()->id(),              // actor
            'login',                   // action
            'auth',                    // module
            'User',                    // entity type
            auth()->id(),              // entity id
            'User login',              // summary
            [],                         // meta
            $request->ip(),            // ip
            $request->userAgent()      // user agent
        );

        return redirect()->intended('/dashboard');
    }

    public function logout(Request $request)
    {
        // simpan dulu user id sebelum logout
        $userId = auth()->id();

        // ✅ AUDIT LOG LOGOUT
        if ($userId) {
            app(AuditService::class)->log(
                $userId,
                'logout',
                'auth',
                'User',
                $userId,
                'User logout',
                [],
                $request->ip(),
                $request->userAgent()
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
