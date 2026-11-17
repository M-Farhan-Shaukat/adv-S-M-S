<?php

namespace App\Http\Controllers\User\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function showLogin()
    {
        // If already logged in, redirect to their dashboard
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }
        return view('user.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email or password is incorrect.']);
        }

        $request->session()->regenerate();

        $user = Auth::user();

        // Check user is active
        if (!$user->is_active) {
            Auth::logout();
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Your account has been deactivated. Contact admin.']);
        }

        // Check school is active (skip for super admin)
        $roles = $user->getRoleNames()->map(fn($r) => strtolower($r));
        $isAdmin = $roles->contains('admin');

        if (!$isAdmin && $user->school && !$user->school->is_active) {
            Auth::logout();
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Your school is inactive. Contact admin.']);
        }

        // Flush permission cache
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $this->redirectByRole($user);
    }

    /**
     * Redirect user to their correct dashboard based on role.
     */
    private function redirectByRole(User $user)
    {
        $roles = $user->getRoleNames()->map(fn($r) => strtolower($r));

        // Super Admin
        if ($roles->contains('admin')) {
            return redirect()->route('admin.dashboard');
        }

        // Principal
        if ($roles->contains('principal') && $user->school) {
            return redirect()->route('school.dashboard', $user->school->slug);
        }

        // Manager / Staff (custom roles or base staff)
        if ($roles->contains('manager') && $user->school) {
            return redirect()->route('school.dashboard', $user->school->slug);
        }

        if ($roles->contains('staff') && $user->school) {
            return redirect()->route('school.dashboard', $user->school->slug);
        }

        // Teacher
        if ($roles->contains('teacher') && $user->school) {
            return redirect()->route('teacher.dashboard', $user->school->slug);
        }

        // Parent
        if ($roles->contains('parent') && $user->school) {
            return redirect()->route('parent.dashboard', $user->school->slug);
        }

        // Student
        if ($roles->contains('student') && $user->school) {
            return redirect()->route('student.dashboard', $user->school->slug);
        }

        // Fallback
        return redirect()->route('user.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function verifyEmail($token)
    {
        $user = User::where('email_verification_token', $token)->first();
        if (!$user) {
            return redirect()->route('login')->with('error', 'Invalid verification link.');
        }
        $user->update(['email_verified_at' => now(), 'email_verification_token' => null]);
        return redirect()->route('login')->with('success', 'Email verified. You can now login.');
    }
}
