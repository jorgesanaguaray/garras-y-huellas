<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderInvoicePdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function __invoke(Request $request, Order $order, OrderInvoicePdf $invoices): Response
    {
        $user = $request->user();
        abort_unless(
            $user && $user->is_active
                && ($user->role === 'admin' || ($order->user_id !== null && (int) $order->user_id === (int) $user->id)),
            404,
        );

        return $invoices->download($order);
    }
}
