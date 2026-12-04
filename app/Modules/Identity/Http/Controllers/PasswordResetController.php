<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Actions\RequestPasswordResetAction;
use App\Modules\Identity\Actions\ResetPasswordWithTokenAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

final class PasswordResetController extends Controller
{
    public function sendResetLink(Request $request, RequestPasswordResetAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $action->execute($validated['email'], $request->ip());

        return back()->with(
            'status',
            'Jika email terdaftar, tautan reset kata sandi telah dikirim.',
        );
    }

    public function reset(Request $request, ResetPasswordWithTokenAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        $action->execute(
            email: $validated['email'],
            plainToken: $validated['token'],
            newPassword: $validated['password'],
            ipAddress: $request->ip(),
        );

        return redirect()
            ->route('login')
            ->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk kembali.');
    }
}
