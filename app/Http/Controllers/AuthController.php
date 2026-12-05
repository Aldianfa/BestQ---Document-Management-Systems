<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the login screen.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        $testUsers = User::with(['organization', 'department'])->get();

        return view('auth.login', compact('testUsers'));
    }

    /**
     * Process standard login.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return $this->redirectByRole(Auth::user());
        }

        return back()->withErrors([
            'email' => 'Kredensial yang diberikan tidak cocok dengan data kami.',
        ])->onlyInput('email');
    }

    /**
     * Quick login helper for development/testing roles.
     */
    public function quickLogin(int $userId): RedirectResponse
    {
        $user = User::findOrFail($userId);
        Auth::login($user);
        request()->session()->regenerate();

        return $this->redirectByRole($user)
            ->with('status', "Masuk sebagai {$user->name} ({$user->role->label()})");
    }

    /**
     * Log the user out.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Redirect user based on their role.
     */
    protected function redirectByRole(User $user): RedirectResponse
    {
        if ($user->isDepartmentPic()) {
            return redirect()->route('my-folders.index');
        }

        return redirect()->route('projects.index');
    }
}
