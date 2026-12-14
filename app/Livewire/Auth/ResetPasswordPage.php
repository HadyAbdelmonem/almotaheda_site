<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The page the emailed link opens: token + email + new password. The token is
 * validated by Laravel's password broker, so an expired or used link shows a
 * clear message instead of quietly doing nothing.
 */
class ResetPasswordPage extends Component
{
    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request()->query('email', '');
    }

    public function updatePassword(): mixed
    {
        $this->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
            'passwordConfirmation' => ['required', 'same:password'],
        ]);

        $status = Password::broker()->reset(
            [
                'email' => strtolower(trim($this->email)),
                'password' => $this->password,
                'password_confirmation' => $this->passwordConfirmation,
                'token' => $this->token,
            ],
            function (User $user, string $password): void {
                $user->forceFill(['password' => $password])->save();
                event(new PasswordReset($user));
            },
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', __('store.password_reset_done'));
        }

        throw ValidationException::withMessages([
            'email' => $status === Password::INVALID_TOKEN
                ? __('store.password_reset_invalid_token')
                : __('store.password_reset_failed'),
        ]);
    }

    public function render(): View
    {
        return view('livewire.auth.reset-password')->layout('layouts.app', [
            'title' => __('store.reset_password'),
            'titleSuffix' => ' — '.setting('store_short_name', 'الصفا'),
            'robots' => 'noindex,follow',
        ]);
    }
}
