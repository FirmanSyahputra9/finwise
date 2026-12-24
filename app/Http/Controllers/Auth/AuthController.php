<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Database\Seeders\DefaultCategorySeeder;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const REMEMBER_DURATION_MINUTES = 7 * 24 * 60;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        /** @var SessionGuard $guard */
        $guard = Auth::guard();
        $guard->setRememberDuration(self::REMEMBER_DURATION_MINUTES);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('ui.invalid_credentials')])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function register(): View
    {
        return view('auth.register');
    }

    public function createAccount(Request $request, DefaultCategorySeeder $categories): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $categories->seedFor($user);
        Auth::login($user);
        $request->session()->regenerate();
        try {
            $user->sendEmailVerificationNotification();
            $request->session()->put('verification_resend_available_at', now()->addMinute()->timestamp);
        } catch (\Throwable $exception) {
            report($exception);
            Log::error('App verification email send failed', [
                'user_id' => $user->id,
                'recipient_domain' => substr(strrchr((string) $user->email, '@') ?: '', 1),
                'exception' => $exception::class,
            ]);
            $request->session()->flash('verification_error', __('ui.verify_email_send_failed'));
        }

        return redirect()->route('verification.notice');
    }

    public function verificationNotice(Request $request): View|RedirectResponse
    {
        if ($request->user()?->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-email', [
            'resendAvailableAt' => (int) $request->session()->get('verification_resend_available_at', 0),
        ]);
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->route('dashboard');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        if ($request->user()?->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $availableAt = (int) $request->session()->get('verification_resend_available_at', 0);
        if ($availableAt > now()->timestamp) {
            return back()->with('verification_error', __('ui.verify_email_cooldown'));
        }

        try {
            $request->user()?->sendEmailVerificationNotification();
        } catch (\Throwable $exception) {
            report($exception);
            Log::error('App verification resend failed', [
                'user_id' => $request->user()?->id,
                'recipient_domain' => substr(strrchr((string) $request->user()?->email, '@') ?: '', 1),
                'exception' => $exception::class,
            ]);

            return back()->with('verification_error', __('ui.verify_email_send_failed'));
        }

        $request->session()->put('verification_resend_available_at', now()->addMinute()->timestamp);

        return back()->with('status', 'verification-link-sent');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
