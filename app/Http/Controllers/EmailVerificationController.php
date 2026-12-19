<?php

namespace App\Http\Controllers;

use App\Mail\VerifyEmailMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * Email confirmation for customer accounts. Email stays optional at
 * registration; when one is given a signed link is mailed and the account is
 * marked confirmed only when that link is opened. Checkout is never blocked.
 */
class EmailVerificationController extends Controller
{
    public static function signedUrl(User $user): string
    {
        return URL::temporarySignedRoute('account.verify', now()->addDays(7), [
            'id' => $user->id,
            'hash' => sha1((string) $user->email),
        ]);
    }

    public static function send(User $user): void
    {
        if ($user->email === null || $user->email === '') {
            return;
        }

        Mail::to($user->email)->send(new VerifyEmailMail($user, self::signedUrl($user)));
    }

    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::query()->find($id);

        if ($user === null || ! hash_equals(sha1((string) $user->email), $hash)) {
            abort(403);
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if (Auth::id() === $user->id) {
            return redirect()->route('account.orders')->with('verified', true);
        }

        return redirect()->route('login')->with('verified_email', true);
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null && $user->email !== null && $user->email !== '' && $user->email_verified_at === null) {
            self::send($user);
        }

        return redirect()->route('account.orders')->with('verify_sent', true);
    }
}
