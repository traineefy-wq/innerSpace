<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public const MODES = ['signup', 'login', 'forgot'];

    /** Same-site relative paths only: starts with "/" and not "//" (or "/\"). */
    public static function safeNext(?string $next, string $default = '/dashboard'): string
    {
        if (is_string($next) && str_starts_with($next, '/') && ! str_starts_with($next, '//') && ! str_starts_with($next, '/\\')) {
            return $next;
        }

        return $default;
    }

    public function show(Request $request): View
    {
        $mode = in_array($request->query('mode'), self::MODES, true) ? $request->query('mode') : 'signup';

        return view('auth.index', [
            'mode' => $mode,
            'next' => self::safeNext($request->query('next')),
            'consents' => self::consentCopy(),
        ]);
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data, $request) {
            $user = User::create([
                'name' => $data['full_name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $types = config('innerspace.required_signup_consents');
            if (! empty($data['marketing_consent'])) {
                $types[] = 'marketing_consent';
            }
            foreach ($types as $type) {
                $user->consents()->create(['consent_type' => $type, 'accepted_at' => now(), 'ip_address' => $request->ip()]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        // New users go straight to their first check-in.
        return redirect('/mood');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Please enter your email address.',
            'password.required' => 'Please enter password.',
        ]);

        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages(['email' => "Too many login attempts. Please try again in {$seconds} seconds."]);
        }

        if (! Auth::attempt(['email' => Str::lower($credentials['email']), 'password' => $credentials['password']], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages(['email' => 'Invalid login credentials.']);
        }

        if (Auth::user()->isSuspended()) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'This account is suspended. Please contact support.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        if (Auth::user()?->isAdmin()) {
            AdminAuditLog::record('admin.login', 'Signed in to the admin console');
        }

        return redirect(self::safeNext($request->input('next')));
    }

    public function forgot(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']], [
            'email.required' => 'Please enter your email address.',
        ]);

        // Same response whether or not the account exists (no account enumeration).
        Password::sendResetLink(['email' => Str::lower($data['email'])]);

        return redirect('/auth?mode=forgot')->with('status', 'Password reset link sent. Please check your email inbox.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/auth?mode=login');
    }

    /** Exact checkbox copy (Appendix A). */
    public static function consentCopy(): array
    {
        return [
            'disclaimer_consent' => 'I understand that InnerSpace Global is an AI mental wellness companion for reflection, journaling, stress support, and emotional clarity. It is not therapy, medical advice, diagnosis, treatment, medication guidance, or emergency support.',
            'emergency_consent' => 'I understand that if I am in immediate danger or may harm myself or someone else, I should contact emergency services immediately. In India, I can call 112, and I should reach out to a trusted person nearby.',
            'privacy_data_consent' => 'I agree that my account data, mood check-ins, session messages, summaries, payment records, and safety flags may be processed to provide the service, maintain safety, and improve reliability, as described in the Privacy Policy.',
            'terms_privacy_consent' => 'I agree to the Terms, Privacy Policy, Disclaimer, and Refund Policy.',
            'marketing_consent' => 'I agree to receive product updates and wellness reminders by email.',
        ];
    }
}
