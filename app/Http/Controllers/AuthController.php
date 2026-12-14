<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): RedirectResponse
    {
        try {
            User::create($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }

        Inertia::flash('message', 'Akun berhasil dibuat. Silakan masuk.');

        return to_route('login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $key = 'login:'.hash('sha256', $request->validated('email').'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik."]);
        }

        if (! Auth::attempt($request->validated() + ['status' => 'Aktif'])) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak valid, atau akun tidak aktif.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $intended = $request->session()->pull('url.intended');

        if ($request->user()->role === 'admin') {
            return to_route('admin.dashboard');
        }

        $votingUrl = route('voting.show');
        if (is_string($intended) && ($intended === $votingUrl || str_starts_with($intended, $votingUrl.'?'))) {
            parse_str(parse_url($intended, PHP_URL_QUERY) ?? '', $query);
            $contestant = $query['kontestan'] ?? null;

            return to_route('voting.show', is_string($contestant) && ctype_digit($contestant) ? ['kontestan' => $contestant] : []);
        }

        return to_route('home');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return to_route('home');
    }
}
