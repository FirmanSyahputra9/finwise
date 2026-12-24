<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProfileEmailChangeController extends Controller
{
    public function confirm(Request $request, string $token): RedirectResponse
    {
        $payload = Cache::pull('profile-email-change:'.$token);
        abort_unless(is_array($payload), 404);
        abort_unless((int) ($payload['user_id'] ?? 0) === (int) $request->user()->id, 403);

        $email = mb_strtolower(trim((string) ($payload['email'] ?? '')));
        abort_unless(filter_var($email, FILTER_VALIDATE_EMAIL) !== false, 422);
        abort_if(User::where('email', $email)->whereKeyNot((int) $request->user()->id)->exists(), 409);

        $request->user()->forceFill([
            'email' => $email,
            'email_verified_at' => now(),
        ])->save();
        session()->forget('pending_email_change');

        return redirect()->route('profile')->with('status', __('ui.profile_email_change_confirmed'));
    }
}
