<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login', [
            'demo' => config('galeria.demo_login') ? config('galeria.demo_accounts') : [],
            'demoPassword' => config('galeria.demo_password'),
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        AuditLog::record('auth.login', Auth::user());

        return redirect()->intended($this->home(Auth::user()));
    }

    /** Masuk satu klik untuk akun di papan demo. Hanya akun yang tercantum di config dan hanya bila demo_login aktif. */
    public function demoLogin(Request $request)
    {
        abort_unless(config('galeria.demo_login'), 404);

        $data = $request->validate(['email' => 'required|email']);
        $account = collect(config('galeria.demo_accounts'))->firstWhere('email', $data['email']);
        abort_unless($account, 404);

        // Dibuat bila belum ada, sehingga papan tetap berfungsi walau database hosting masih kosong.
        $user = User::firstOrCreate(
            ['email' => $account['email']],
            ['name' => $account['name'], 'password' => config('galeria.demo_password'), 'role' => $account['role']]
        );

        Auth::login($user);
        $request->session()->regenerate();
        AuditLog::record('auth.demo_login', $user);

        return redirect($this->home($user));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:8|confirmed',
            // Hanya dua peran yang boleh dipilih sendiri; kurator dan admin ditetapkan oleh admin.
            'role' => ['required', Rule::in(['bidder', 'artist'])],
        ]);

        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();
        AuditLog::record('auth.register', $user);

        return redirect($this->home($user));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function home(User $user): string
    {
        return match ($user->role) {
            'admin' => route('admin.dashboard'),
            'curator' => route('curator.queue'),
            'artist' => route('artist.artworks.index'),
            default => route('home'),
        };
    }
}
