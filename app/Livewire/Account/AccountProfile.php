<?php

namespace App\Livewire\Account;

use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/** Profile data + password change (spec §6.8, Phase 7). */
class AccountProfile extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    /** Only read when the email address is being changed (see save()). */
    public string $emailPassword = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->name = (string) $user->name;
        $this->phone = (string) ($user->phone ?? '');
        $this->email = (string) ($user->email ?? '');
    }

    public function save(): void
    {
        $user = Auth::user();
        $phone = $this->phone !== '' ? Phone::normalize($this->phone) : null;
        if ($phone !== null && ! Phone::isValidMobile($phone)) {
            throw ValidationException::withMessages(['phone' => __('store.invalid_phone')]);
        }

        // The phone and the email are the only two ways in. Clearing both left
        // an account nobody could ever sign into again, and the page looked
        // saved afterwards (audit, 21 Dec 2026).
        if ($phone === null && trim($this->email) === '') {
            throw ValidationException::withMessages(['phone' => __('store.identifier_required')]);
        }

        // The email is where a password reset link goes, so changing it is a
        // takeover path for anyone holding a borrowed session: it asks for the
        // current password. The phone stays as it was (owner decision, 21 Dec
        // 2026).
        $email = trim($this->email) !== '' ? strtolower(trim($this->email)) : null;
        $emailChanged = $email !== ($user->email !== null ? strtolower((string) $user->email) : null);

        if ($emailChanged) {
            if (trim($this->emailPassword) === '') {
                throw ValidationException::withMessages(['emailPassword' => __('store.current_password_for_email')]);
            }
            if (! Hash::check($this->emailPassword, $user->password)) {
                throw ValidationException::withMessages(['emailPassword' => __('store.wrong_current_password')]);
            }
        }

        $this->email = $email ?? '';

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);
        if ($phone !== null && $user->newQuery()->where('phone', $phone)->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages(['phone' => __('store.identifier_taken')]);
        }

        $user->update([
            'name' => $this->name,
            'phone' => $phone,
            'email' => $email,
        ]);
        $this->reset('emailPassword');
        $this->dispatch('toast', message: __('store.saved_successfully'), type: 'success');
    }

    public function changePassword(): void
    {
        $user = Auth::user();

        // A signed-in session is not a licence to guess the current password:
        // five tries a minute per account, then the form stops answering
        // (audit, 22 Dec 2026).
        $key = 'account-password:'.$user->getKey();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['currentPassword' => __('store.password_change_throttled')]);
        }

        $this->validate([
            'currentPassword' => ['required'],
            'newPassword' => ['required', 'string', 'min:8'],
            'newPasswordConfirmation' => ['required', 'same:newPassword'],
        ]);

        if (! Hash::check($this->currentPassword, $user->password)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['currentPassword' => __('store.wrong_current_password')]);
        }

        RateLimiter::clear($key);

        // The remember-me token is rotated with the password, so a browser that
        // stayed signed in on the old password is signed out (audit, 22 Dec 2026).
        $user->forceFill([
            'password' => $this->newPassword, // hashed cast
            'remember_token' => Str::random(60),
        ])->save();

        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        $this->dispatch('toast', message: __('store.saved_successfully'), type: 'success');
    }

    public function render(): View
    {
        return view('livewire.account.profile')->layout('layouts.app', ['title' => __('store.my_profile'), 'robots' => 'noindex,follow']);
    }
}
