<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Printable commercial invoice/receipt (spec §7.2). The admin can open any
 * order; a customer can open the receipt for their own order, and the guest
 * session that placed the order can open it straight from the success page.
 * All values come from immutable order snapshots — never live product data.
 * This is NOT an Egyptian Tax Authority e-invoice.
 */
class InvoiceController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        $user = $request->user();
        $isAdmin = (bool) $user?->is_admin;
        $isOwner = $user !== null && $order->user_id !== null && (int) $order->user_id === (int) $user->getKey();
        $isCreatorSession = session()->get('order.success.'.$order->order_number) === true;

        abort_unless($isAdmin || $isOwner || $isCreatorSession, 403);

        $order->load(['items', 'user']);

        return view('orders.invoice', ['order' => $order]);
    }
}
