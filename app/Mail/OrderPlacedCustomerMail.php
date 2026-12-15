<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Order confirmation for the customer, in the shop's own Arabic template.
 * Sent after the response is flushed, so a slow or failing mail server can
 * never delay or break checkout.
 */
class OrderPlacedCustomerMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'تم استلام طلبك '.$this->order->order_number.' — '.(string) setting('store_name', 'الصفا للتوريدات الكهربائية'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-placed-customer',
            with: [
                'order' => $this->order,
                'items' => $this->order->items()->get(),
                'storeName' => (string) setting('store_name', 'الصفا للتوريدات الكهربائية'),
                'paymentLabel' => $this->order->payment_method->label(),
                'storePhone' => (string) (setting('phones', ['01033808633'])[0] ?? ''),
                'trackUrl' => route('track-order'),
            ],
        );
    }
}
