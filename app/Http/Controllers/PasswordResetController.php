<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResetPasswordRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    /**
     * Display the password reset form
     * 
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function showResetForm(Request $request)
    {
        // Validate that token and email are present
        if (!$request->has('token') || !$request->has('email')) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Invalid password reset link. Please request a new one.']);
        }

        return view('auth.reset-password', [
            'token' => $request->input('token'),
            'email' => $request->input('email')
        ]);
    }

    /**
     * Handle password reset submission
     * 
     * @param ResetPasswordRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function reset(ResetPasswordRequest $request)
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();

                // Revoke all existing tokens
                $user->tokens()->delete();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('password.reset.success')
                ->with('status', 'Password has been reset successfully. You can now login with your new password.');
        }

        return back()->withErrors(['email' => [__($status)]]);
    }

    /**
     * Display password reset success page
     * 
     * @return \Illuminate\View\View
     */
    public function success()
    {
        return view('auth.reset-password-success');
    }
}
