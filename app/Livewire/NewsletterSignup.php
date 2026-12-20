<?php

namespace App\Livewire;

use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Email signup on the home page (roadmap 2.10). Stores the address and the
 * form it came from, nothing else. A hidden honeypot field catches bots, and
 * one IP can submit a handful of times an hour.
 */
class NewsletterSignup extends Component
{
    #[Validate('required|string|email|max:190')]
    public string $email = '';

    /** Honeypot: a real person never fills this, a bot usually does. */
    public string $website = '';

    public bool $done = false;

    public function submit(): void
    {
        if (trim($this->website) !== '') {
            // Silently accept and store nothing: telling a bot it failed only
            // teaches it to try again.
            $this->done = true;

            return;
        }

        $key = 'newsletter:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'محاولات كتير من نفس الجهاز — جرّب تاني بعد شوية.',
            ]);
        }
        RateLimiter::hit($key, 3600);

        $this->validate();

        NewsletterSubscriber::query()->firstOrCreate(
            ['email' => mb_strtolower(trim($this->email))],
            ['source' => 'home'],
        );

        $this->done = true;
        $this->email = '';
    }

    public function render()
    {
        return view('livewire.newsletter-signup');
    }
}
