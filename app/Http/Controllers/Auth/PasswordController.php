<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** /auth/update-password: reset (token + email from the email link) or change (signed in). */
class PasswordController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        $token = $request->query('token');
        if (! $token && ! Auth::check()) {
            return redirect('/auth?mode=login&next=/auth/update-password');
        }

        return view('auth.update-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $messages = [
            'password.min' => 'Password should be at least 8 characters.',
            'password.confirmed' => 'Passwords do not match.',
            'password.required' => 'Password should be at least 8 characters.',
        ];

        if ($request->filled('token')) {
            $data = $request->validate([
                'token' => ['required', 'string'],
                'email' => ['required', 'email'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ], $messages);

            $status = Password::reset(
                ['email' => Str::lower($data['email']), 'password' => $data['password'], 'password_confirmation' => $request->input('password_confirmation'), 'token' => $data['token']],
                function ($user, $password) {
                    $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                    event(new PasswordReset($user));
                }
            );

            if ($status !== Password::PASSWORD_RESET) {
                throw ValidationException::withMessages(['password' => 'This reset link is invalid or has expired. Please request a new one.']);
            }

            return redirect('/auth?mode=login')->with('status', 'Password updated successfully. Please log in.');
        }

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], $messages + ['current_password.required' => 'Please enter your current password.']);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Your current password is incorrect.']);
        }

        $user->forceFill(['password' => $data['password']])->save();

        return redirect('/settings')->with('status', 'Password updated successfully.');
    }
}
