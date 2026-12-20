<?php

namespace App\Livewire;

use App\Mail\OwnerFormMail;
use App\Models\User;
use App\Models\WholesaleRequest;
use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Wholesale request form (spec §6.9): validation, honeypot, throttle;
 * requests land in wholesale_requests with status `new`.
 */
class WholesaleForm extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $company = '';

    public string $monthlyVolume = '';

    public string $governorate = '';

    public string $message = '';

    /** Honeypot: real users never fill this hidden field. */
    public string $website = '';

    public bool $sent = false;

    public function submit(): void
    {
        if ($this->website !== '') {
            $this->sent = true;

            return;
        }

        $key = 'wholesale-form:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('message', __('store.form_throttled'));

            return;
        }
        RateLimiter::hit($key, 60);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'company' => ['nullable', 'string', 'max:255'],
            'monthlyVolume' => ['nullable', 'string', 'max:255'],
            'governorate' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        if (! Phone::isValidMobile($this->phone)) {
            $this->addError('phone', __('store.invalid_phone'));

            return;
        }

        $wholesaleRequest = WholesaleRequest::create([
            'name' => $this->name,
            'phone' => Phone::normalize($this->phone),
            'company' => $this->company !== '' ? $this->company : null,
            'monthly_volume' => $this->monthlyVolume !== '' ? $this->monthlyVolume : null,
            'governorate' => $this->governorate !== '' ? $this->governorate : null,
            'message' => $this->message !== '' ? $this->message : null,
            'status' => 'new',
        ]);

        $this->notifyOwner($wholesaleRequest);

        $this->reset(['name', 'phone', 'company', 'monthlyVolume', 'governorate', 'message']);
        $this->sent = true;
    }

    /**
     * Email the saved request to the store owner (Phase 10.2), same rules as
     * the contact form: after the response, failures logged, never surfaced.
     */
    private function notifyOwner(WholesaleRequest $wholesaleRequest): void
    {
        $ownerEmails = User::query()->where('is_admin', true)->pluck('email')->filter()->all();
        if ($ownerEmails === []) {
            return;
        }

        dispatch(function () use ($wholesaleRequest, $ownerEmails): void {
            foreach ($ownerEmails as $address) {
                try {
                    Mail::to($address)->send(new OwnerFormMail(
                        __('store.wholesale_title').' — '.$wholesaleRequest->name,
                        [
                            'الاسم' => (string) $wholesaleRequest->name,
                            'الموبايل' => (string) $wholesaleRequest->phone,
                            'الشركة' => (string) ($wholesaleRequest->company ?: '—'),
                            'حجم الشراء الشهري' => (string) ($wholesaleRequest->monthly_volume ?: '—'),
                            'المحافظة' => (string) ($wholesaleRequest->governorate ?: '—'),
                            'تفاصيل الطلب' => (string) ($wholesaleRequest->message ?: '—'),
                        ],
                    ));
                } catch (\Throwable $e) {
                    Log::error('wholesale owner mail failed', ['to' => $address, 'error' => $e->getMessage()]);
                }
            }
        })->afterResponse();
    }

    public function render(): View
    {
        return view('livewire.wholesale-form');
    }
}
