<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('password.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        $currentSessionId = $request->session()->getId();

        $user->update(['password' => $data['password']]);

        // Invalidate "remember me" cookies held by other browsers/devices.
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        // Drop every other active session for this account.
        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        // Rotate the current session id as well, keeping this browser signed in.
        $request->session()->regenerate();

        AuditLog::record('auth.password.changed', $user, [], [
            'changed_at' => now()->toDateTimeString(),
            'other_sessions_revoked' => true,
        ]);

        return redirect()
            ->route('password.edit')
            ->with('status', 'Password changed. Other devices have been signed out.');
    }
}
