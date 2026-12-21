<?php

namespace App\Mail;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * "Your order has been cancelled" for the customer, in the same Arabic
 * template as the order confirmation. Sent after the response is flushed, so
 * a slow or failing mail server can never delay or break the status change.
 */
class OrderCancelledCustomerMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'تم إلغاء طلبك '.$this->order->order_number.' — '.(string) setting('store_name', 'الصفا للتوريدات الكهربائية'),
        );
    }

    public function content(): Content
    {
        // Money already sent needs a sentence the customer can act on: a
        // cancelled order that was paid by transfer (or card) is owed a refund.
        $paid = $this->order->payment_status === PaymentStatus::Paid
            && in_array($this->order->payment_method, [PaymentMethod::BankTransfer, PaymentMethod::Card], true);

        return new Content(
            view: 'emails.order-cancelled-customer',
            with: [
                'order' => $this->order,
                'items' => $this->order->items()->get(),
                'storeName' => (string) setting('store_name', 'الصفا للتوريدات الكهربائية'),
                'storePhone' => \App\Support\StoreContact::phone(),
                'refundDue' => $paid,
                'refundAmount' => number_format((float) $this->order->total, 2, '.', ','),
            ],
        );
    }
}
