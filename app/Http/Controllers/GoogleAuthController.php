<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\GoogleOAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * "Sign in with Google" for customers (owner request, 22 Dec 2026).
 *
 * Two rules the shop has to keep: an existing password is never replaced, and
 * an admin account is never signed in through Google - the panel keeps its own
 * login. A first-time visitor gets a customer row with a random password they
 * never see, so the account behaves like any other and "forgot password" can
 * still give it one.
 */
class GoogleAuthController extends Controller
{
    /** Send the browser to Google's consent screen. */
    public function redirect(): RedirectResponse
    {
        abort_unless(GoogleOAuth::enabled(), 404);

        return redirect()->away(GoogleOAuth::authorizeUrl());
    }

    /** Google comes back here with ?code and ?state. */
    public function callback(Request $request): RedirectResponse
    {
        abort_unless(GoogleOAuth::enabled(), 404);

        $expected = GoogleOAuth::pullState();
        $verifier = GoogleOAuth::pullVerifier();

        if ($request->filled('error')) {
            return $this->fail(__('store.google_cancelled'));
        }

        $state = (string) $request->query('state', '');

        if ($expected === null || $state === '' || ! hash_equals($expected, $state)) {
            return $this->fail(__('store.google_failed'));
        }

        $code = (string) $request->query('code', '');

        if ($code === '') {
            return $this->fail(__('store.google_failed'));
        }

        $token = GoogleOAuth::exchange($code, $verifier);

        if ($token === null) {
            return $this->fail(__('store.google_failed'));
        }

        $profile = GoogleOAuth::profile($token['access_token']);

        if ($profile === null) {
            return $this->fail(__('store.google_failed'));
        }

        $subject = isset($profile['sub']) ? trim((string) $profile['sub']) : '';
        $email = isset($profile['email']) ? strtolower(trim((string) $profile['email'])) : '';
        $verified = ! empty($profile['email_verified']);

        if ($subject === '' || $email === '') {
            return $this->fail(__('store.google_failed'));
        }

        // An unverified Google email is not proof of anything, and this shop
        // uses the address to reach the customer about orders.
        if (! $verified) {
            return $this->fail(__('store.google_email_unverified'));
        }

        $displayName = isset($profile['name']) ? trim((string) $profile['name']) : '';
        if ($displayName === '') {
            $displayName = Str::before($email, '@');
        }

        $user = $this->match($subject, $email, $displayName);

        if ($user === null) {
            return $this->fail(__('store.google_failed'));
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('account.profile'));
    }

    /**
     * Returning user by Google subject, else by verified email, else a new
     * customer. Null means "refuse": an admin account, or an email already
     * tied to a different Google account.
     */
    private function match(string $subject, string $email, string $name): ?User
    {
        $user = User::query()->where('google_id', $subject)->first();

        if ($user !== null) {
            return $user->is_admin ? null : $user;
        }

        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            if ($existing->is_admin) {
                return null;
            }

            if (blank($existing->google_id)) {
                // Linking is the only thing written here: the password, the
                // name and everything else on the row stay as the customer
                // left them.
                $existing->forceFill(['google_id' => $subject])->save();

                return $existing;
            }

            return $existing->google_id === $subject ? $existing : null;
        }

        $user = new User();
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'google_id' => $subject,
            'email_verified_at' => now(),
            'password' => Hash::make(Str::random(48)),
        ])->save();

        return $user;
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['identifier' => $message]);
    }
}
