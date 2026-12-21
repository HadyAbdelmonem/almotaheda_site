<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * "Your order has been delivered" for the customer, in the same Arabic
 * template as the order confirmation. Sent after the response is flushed,
 * so a slow or failing mail server can never delay or break the status change.
 */
class OrderDeliveredCustomerMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'تم توصيل طلبك '.$this->order->order_number.' — '.(string) setting('store_name', 'الصفا للتوريدات الكهربائية'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-delivered-customer',
            with: [
                'order' => $this->order,
                'storeName' => (string) setting('store_name', 'الصفا للتوريدات الكهربائية'),
                'storePhone' => \App\Support\StoreContact::phone(),
            ],
        );
    }
}
