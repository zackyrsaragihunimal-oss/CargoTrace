<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'lowercase', 'email'],
        ]);

        // Hanya kirim token untuk akun aktif; jangan membocorkan status keberadaan akun.
        $user = User::query()
            ->where('email', strtolower(trim($validated['email'])))
            ->where('is_active', true)
            ->first();

        if ($user) {
            Password::broker()->sendResetLink(['email' => $user->email]);
        }

        return back()->with('status', __('auth.reset_link_sent_notice'));
    }
}
