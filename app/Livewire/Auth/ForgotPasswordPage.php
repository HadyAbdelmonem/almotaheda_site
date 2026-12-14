<?php

namespace App\Livewire\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Customer "forgot password" request form. One identifier (email), because
 * the reset link can only be delivered by email. The response is always the
 * same whether or not the address has an account, so the form cannot be used
 * to discover who shops here.
 */
class ForgotPasswordPage extends Component
{
    public string $email = '';

    public bool $sent = false;

    public function send(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $key = 'password.email:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('store.login_throttled')]);
        }
        RateLimiter::hit($key, 60);

        Password::broker()->sendResetLink(['email' => strtolower(trim($this->email))]);

        // Same answer either way (no account enumeration).
        $this->sent = true;
        $this->email = '';
    }

    public function render(): View
    {
        return view('livewire.auth.forgot-password')->layout('layouts.app', [
            'title' => __('store.forgot_password'),
            'titleSuffix' => ' — '.setting('store_short_name', 'الصفا'),
            'robots' => 'noindex,follow',
        ]);
    }
}
