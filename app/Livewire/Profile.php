<?php

namespace App\Livewire;

use App\Models\User;
use App\Notifications\PendingEmailChangeNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Profile extends Component
{
    public string $name = '';

    public string $email = '';

    public string $language = 'id';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public ?string $pendingEmailChange = null;

    public function mount(): void
    {
        $this->name = $this->authenticatedUser()->name;
        $this->email = $this->authenticatedUser()->email;
        $this->language = session('locale', 'id');
        $this->pendingEmailChange = session('pending_email_change');
    }

    public function updatedLanguage(string $language): void
    {
        if (! in_array($language, ['id', 'en', 'ja'], true)) {
            $this->language = session('locale', 'id');

            return;
        }

        session(['locale' => $language]);
        app()->setLocale($language);
        $this->dispatch('locale-changed', locale: $language);
        $this->redirect(route('profile'), navigate: true);
    }

    public function updateProfile(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore(Auth::id())],
        ]);

        $user = $this->authenticatedUser();
        $currentEmail = (string) $user->email;
        $requestedEmail = mb_strtolower(trim($this->email));

        $user->update(['name' => $this->name]);

        if (! hash_equals(mb_strtolower($currentEmail), $requestedEmail)) {
            $previousToken = session('profile_email_change_token');
            if (is_string($previousToken) && $previousToken !== '') {
                Cache::forget('profile-email-change:'.$previousToken);
            }
            $token = Str::random(64);
            Cache::put('profile-email-change:'.$token, [
                'user_id' => $user->id,
                'email' => $requestedEmail,
            ], now()->addHour());
            session(['pending_email_change' => $requestedEmail]);
            session(['profile_email_change_token' => $token]);
            $this->pendingEmailChange = $requestedEmail;
            $url = URL::temporarySignedRoute('profile.email-change.confirm', now()->addHour(), ['token' => $token]);

            try {
                Notification::route('mail', $requestedEmail)
                    ->notify(new PendingEmailChangeNotification($url));
            } catch (\Throwable $exception) {
                report($exception);
                Log::error('App profile email-change notification failed', [
                    'user_id' => $user->id,
                    'recipient_domain' => substr(strrchr($requestedEmail, '@') ?: '', 1),
                    'exception' => $exception::class,
                ]);
                session()->flash('verification_error', __('ui.profile_email_verification_send_failed'));

                return;
            }

            $this->dispatch('app-toast', message: __('ui.profile_email_verification_sent'));

            return;
        }

        $this->dispatch('profile-updated');
        $this->dispatch('app-toast', message: __('ui.profile_updated'));
    }

    public function resendPendingEmailChange(): void
    {
        $email = $this->pendingEmailChange;
        $user = $this->authenticatedUser();
        abort_unless(is_string($email) && $email !== '', 404);

        $previousToken = session('profile_email_change_token');
        if (is_string($previousToken) && $previousToken !== '') {
            Cache::forget('profile-email-change:'.$previousToken);
        }

        $token = Str::random(64);
        Cache::put('profile-email-change:'.$token, [
            'user_id' => $user->id,
            'email' => mb_strtolower($email),
        ], now()->addHour());
        session(['profile_email_change_token' => $token]);

        $url = URL::temporarySignedRoute('profile.email-change.confirm', now()->addHour(), ['token' => $token]);

        try {
            Notification::route('mail', $email)
                ->notify(new PendingEmailChangeNotification($url));
        } catch (\Throwable $exception) {
            report($exception);
            session()->flash('verification_error', __('ui.profile_email_verification_send_failed'));

            return;
        }

        $this->dispatch('app-toast', message: __('ui.profile_email_verification_sent'));
    }

    public function cancelPendingEmailChange(): void
    {
        $token = session('profile_email_change_token');
        if (is_string($token) && $token !== '') {
            Cache::forget('profile-email-change:'.$token);
        }

        session()->forget(['pending_email_change', 'profile_email_change_token']);
        $this->pendingEmailChange = null;
        $this->email = $this->authenticatedUser()->email;
        $this->dispatch('app-toast', message: __('ui.profile_email_change_cancelled'));
    }

    public function updatePassword(): void
    {
        $this->validate([
            'currentPassword' => ['required', 'current_password'],
            'newPassword' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'currentPassword.current_password' => __('ui.password_incorrect'),
            'newPassword.confirmed' => __('ui.password_confirmation'),
        ]);

        $this->authenticatedUser()->update(['password' => Hash::make($this->newPassword)]);
        $this->reset('currentPassword', 'newPassword', 'newPassword_confirmation');
        $this->dispatch('password-updated');
        $this->dispatch('app-toast', message: __('ui.password_updated'));
    }

    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        $this->redirect('/', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.profile.index', ['user' => $this->authenticatedUser()]);
    }

    private function authenticatedUser(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
