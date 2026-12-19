<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * New-order notification for the shop owner, so a new order is not missed
 * when nobody is looking at the admin panel.
 */
class OrderPlacedOwnerMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'طلب جديد '.$this->order->order_number.' — '.number_format((float) $this->order->total, 2, '.', ',').' ج.م',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-placed-owner',
            with: [
                'order' => $this->order,
                'items' => $this->order->items()->get(),
                'storeName' => (string) setting('store_name', 'الصفا للتوريدات الكهربائية'),
                'paymentLabel' => $this->order->payment_method->label(),
                'adminUrl' => route('filament.admin.resources.orders.view', ['record' => $this->order->getKey()]),
            ],
        );
    }
}
