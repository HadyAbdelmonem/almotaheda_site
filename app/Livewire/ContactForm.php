<?php

namespace App\Livewire;

use App\Mail\OwnerFormMail;
use App\Models\ContactMessage;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Contact form (spec §6.9): validation, hand-written honeypot and
 * rate limiting; messages land in contact_messages for the admin.
 */
class ContactForm extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $message = '';

    /** Honeypot: real users never fill this hidden field. */
    public string $website = '';

    public bool $sent = false;

    public function submit(): void
    {
        if ($this->website !== '') {
            // Bot caught by the honeypot: pretend success, store nothing.
            $this->sent = true;

            return;
        }

        $key = 'contact-form:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('message', __('store.form_throttled'));

            return;
        }
        RateLimiter::hit($key, 60);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        if (! Phone::isValidMobile($this->phone)) {
            $this->addError('phone', __('store.invalid_phone'));

            return;
        }

        $contactMessage = ContactMessage::create([
            'name' => $this->name,
            'phone' => Phone::normalize($this->phone),
            'email' => $this->email !== '' ? $this->email : null,
            'message' => $this->message,
        ]);

        $this->notifyOwner($contactMessage);

        $this->reset(['name', 'phone', 'email', 'message']);
        $this->sent = true;
    }

    /**
     * Email the saved message to the store owner (Phase 10.1). Sent after the
     * response so a slow or broken mail server can never delay the form, and
     * every failure is logged instead of shown to the visitor.
     */
    private function notifyOwner(ContactMessage $contactMessage): void
    {
        $ownerEmails = User::query()->where('is_admin', true)->pluck('email')->filter()->all();
        if ($ownerEmails === []) {
            return;
        }

        dispatch(function () use ($contactMessage, $ownerEmails): void {
            foreach ($ownerEmails as $address) {
                try {
                    Mail::to($address)->send(new OwnerFormMail(
                        __('store.contact_us').' — '.$contactMessage->name,
                        [
                            'الاسم' => (string) $contactMessage->name,
                            'الموبايل' => (string) $contactMessage->phone,
                            'البريد' => (string) ($contactMessage->email ?: '—'),
                            'الرسالة' => (string) $contactMessage->message,
                        ],
                    ));
                } catch (\Throwable $e) {
                    Log::error('contact owner mail failed', ['to' => $address, 'error' => $e->getMessage()]);
                }
            }
        })->afterResponse();
    }

    public function render(): View
    {
        return view('livewire.contact-form');
    }
}
