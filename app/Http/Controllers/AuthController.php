<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private ActivityLogger $activityLogger) {}

    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Masuk dengan username atau email.
     *
     * @throws ValidationException
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $throttleKey = Str::transliterate(Str::lower($request->string('username')).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.',
            ]);
        }

        $login = $request->string('username')->trim()->value();
        $user = User::query()->where('username', $login)->orWhere('email', $login)->first();

        if ($user === null || ! Auth::validate(['id' => $user->id, 'password' => $request->input('password')])) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'username' => 'Nama pengguna atau kata sandi salah.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'username' => 'Akun Anda dinonaktifkan. Hubungi administrator.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $this->activityLogger->log($user, 'LOGIN', 'AUTH', ['username' => $user->username]);

        return redirect()->intended(route('dashboard'))
            ->with('toast', $this->toast("Selamat datang, {$user->full_name}", $user->role->label()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $this->activityLogger->log($user, 'LOGOUT', 'AUTH', ['username' => $user->username]);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('toast', $this->toast('Anda telah keluar'));
    }
}
