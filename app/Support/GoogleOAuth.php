<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * "Sign in with Google" for customer accounts, written by hand: the shop runs
 * on shared hosting where adding a composer package means re-uploading vendor,
 * so the three calls the flow needs are made with Laravel's HTTP client.
 *
 * The flow is the standard authorization-code one with PKCE (S256): the state
 * token and the code verifier are kept in the session, the verifier never
 * leaves the server, and the callback refuses anything whose state does not
 * match the one this browser started.
 *
 * Nothing here runs unless both credentials are in the environment; every
 * caller asks enabled() first.
 */
class GoogleOAuth
{
    public const AUTH_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';

    public const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';

    public const USERINFO_ENDPOINT = 'https://openidconnect.googleapis.com/v1/userinfo';

    public const SCOPE = 'openid email profile';

    /** Both halves of the client are needed; either missing keeps the feature off. */
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    /** The callback URL Google redirects to; must match the one in the console. */
    public static function redirectUri(): string
    {
        $configured = config('services.google.redirect');

        return is_string($configured) && $configured !== '' ? $configured : url('/auth/google/callback');
    }

    /**
     * Build the consent URL and put a fresh state token and PKCE verifier in
     * the session. Both are single-use: the callback pulls them.
     */
    public static function authorizeUrl(): string
    {
        $state = Str::random(48);
        $verifier = Str::random(64);

        session()->put('google.oauth.state', $state);
        session()->put('google.oauth.verifier', $verifier);
        session()->put('google.oauth.started_at', now()->getTimestamp());

        $query = http_build_query([
            'client_id' => (string) config('services.google.client_id'),
            'redirect_uri' => self::redirectUri(),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'state' => $state,
            'code_challenge' => self::challenge($verifier),
            'code_challenge_method' => 'S256',
            'access_type' => 'online',
            'prompt' => 'select_account',
        ]);

        return self::AUTH_ENDPOINT.'?'.$query;
    }

    /** PKCE S256: base64url of the SHA-256 of the verifier, unpadded. */
    public static function challenge(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    /** The state this browser started with, read once. */
    public static function pullState(): ?string
    {
        $state = session()->pull('google.oauth.state');

        return is_string($state) && $state !== '' ? $state : null;
    }

    /** The PKCE verifier for this attempt, read once. */
    public static function pullVerifier(): ?string
    {
        $verifier = session()->pull('google.oauth.verifier');

        return is_string($verifier) && $verifier !== '' ? $verifier : null;
    }

    /**
     * Trade the authorization code for an access token.
     *
     * @return array{access_token: string}|null null on any refusal
     */
    public static function exchange(string $code, ?string $verifier): ?array
    {
        $payload = array_filter([
            'code' => $code,
            'client_id' => (string) config('services.google.client_id'),
            'client_secret' => (string) config('services.google.client_secret'),
            'redirect_uri' => self::redirectUri(),
            'grant_type' => 'authorization_code',
            'code_verifier' => $verifier,
        ], static fn ($value) => $value !== null && $value !== '');

        try {
            $response = Http::asForm()->acceptJson()->timeout(20)->post(self::TOKEN_ENDPOINT, $payload);
        } catch (\Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $token = $response->json('access_token');

        return is_string($token) && $token !== '' ? ['access_token' => $token] : null;
    }

    /**
     * Read the profile behind the token.
     *
     * @return array<string, mixed>|null
     */
    public static function profile(string $accessToken): ?array
    {
        try {
            $response = Http::withToken($accessToken)->acceptJson()->timeout(20)->get(self::USERINFO_ENDPOINT);
        } catch (\Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $data = $response->json();

        return is_array($data) ? $data : null;
    }
}
