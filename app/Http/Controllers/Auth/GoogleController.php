<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Google sign-in is not configured yet.']);
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Only existing, active AXCESS accounts may sign in with Google.
     * The account is matched by Google id first, then by email.
     */
    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')
                ->withErrors(['email' => 'Google sign-in failed. Please try again.']);
        }

        $user = User::query()
            ->where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user === null) {
            return redirect()->route('login')
                ->withErrors(['email' => 'No AXCESS account uses that Google email.']);
        }

        if ($user->status !== 'active') {
            return redirect()->route('login')
                ->withErrors(['email' => 'This account is inactive. Contact your manager.']);
        }

        if (blank($user->google_id)) {
            $user->forceFill(['google_id' => $googleUser->getId()])->save();
        }

        Auth::login($user, true);
        request()->session()->regenerate();

        AuditLog::record('auth.google.login', $user, [], ['google_id' => $user->google_id]);

        return redirect()->intended(route('dashboard'));
    }
}
