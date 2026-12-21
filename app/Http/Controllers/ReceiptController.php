<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bank-transfer receipt handling (spec §4.8, Phase 10).
 *
 * Upload: the order owner (authenticated) or a guest who proves the
 * same order-number + phone match used by order tracking. The file
 * goes to the PRIVATE local disk — it is never publicly addressable.
 * A receipt is evidence for the admin's manual verification only; it
 * never changes payment status by itself.
 *
 * View: admins only, streamed through this authorized route.
 */
class ReceiptController extends Controller
{
    public function upload(Request $request, string $orderNumber): RedirectResponse
    {
        // One answer for everything the caller may not act on: an order number
        // that does not exist, somebody else's order, and a wrong phone all
        // answer 403. Answering 404/422/403 told an anonymous visitor which
        // order numbers exist and how each one was paid (audit, 21 Dec 2026).
        $order = Order::query()->where('order_number', $orderNumber)->first();

        abort_if($order === null || ! $this->canAccess($request, $order), 403);

        abort_unless($order->payment_method === PaymentMethod::BankTransfer, 422);

        $request->validate([
            'receipt' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $file = $request->file('receipt');
        // The extension is derived from the detected MIME type, not from the
        // client-supplied file name (audit, 18 Dec 2026). The private disk is
        // not web-served, but the stored name should not be the caller's.
        $path = 'receipts/'.$order->order_number.'/'.Str::uuid().'.'.$file->extension();
        Storage::disk('local')->putFileAs(dirname($path), $file, basename($path));

        if ($order->payment_proof !== null) {
            Storage::disk('local')->delete($order->payment_proof);
        }
        $order->payment_proof = $path;
        $order->save();

        // The tracking page is a Livewire component, so a plain redirect back
        // re-mounts it empty: the customer landed on the blank search form and
        // never saw the confirmation for the order they had just uploaded for.
        // Hand that order back through the session and the page reopens on it.
        if (str_contains((string) url()->previous(), '/track-order')) {
            session()->put('receipt.track', [
                'order_number' => $order->order_number,
                'phone' => $order->phone,
            ]);

            return redirect()->route('track-order')->with('receipt_uploaded', true);
        }

        return back()->with('receipt_uploaded', true);
    }

    /** Admin-only view of a private receipt. */
    public function show(Request $request, Order $order): StreamedResponse
    {
        abort_unless($request->user() !== null && $request->user()->is_admin, 403);
        abort_if($order->payment_proof === null, 404);
        abort_unless(Storage::disk('local')->exists($order->payment_proof), 404);

        return Storage::disk('local')->download($order->payment_proof);
    }

    private function canAccess(Request $request, Order $order): bool
    {
        $user = $request->user();
        if ($user !== null && ($user->is_admin || ($order->user_id !== null && (int) $order->user_id === (int) $user->id))) {
            return true;
        }

        // Guest: the success-page session, or an exact phone match with
        // the order (the same proof as guest order tracking, §4.9).
        if (session()->get('order.success.'.$order->order_number) === true) {
            return true;
        }
        $phone = (string) $request->input('phone', '');

        return $phone !== '' && Phone::normalize($phone) === $order->phone;
    }
}
