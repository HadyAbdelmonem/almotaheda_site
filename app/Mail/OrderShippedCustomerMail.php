<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * "Your order has shipped" for the customer, in the same Arabic template as
 * the order confirmation. Sent after the response is flushed, so a slow or
 * failing mail server can never delay or break the status change.
 */
class OrderShippedCustomerMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'تم شحن طلبك '.$this->order->order_number.' — '.(string) setting('store_name', 'الصفا للتوريدات الكهربائية'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-shipped-customer',
            with: [
                'order' => $this->order,
                'items' => $this->order->items()->get(),
                'storeName' => (string) setting('store_name', 'الصفا للتوريدات الكهربائية'),
                'storePhone' => \App\Support\StoreContact::phone(),
                'trackUrl' => route('track-order'),
                'shippingCompany' => trim((string) $this->order->shipping_company),
                'trackingNumber' => trim((string) $this->order->tracking_number),
            ],
        );
    }
}
