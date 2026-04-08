<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;

class OrderAdminController extends Controller
{
    public function index()
    {
        $orders = Purchase::with(['user', 'recipe'])
            ->latest()
            ->paginate(5);

        return view('admin.orders.index', compact('orders'));
    }

    public function destroy(Purchase $order)
    {
        if (! in_array($order->status, ['payment_error', 'expired'], true)) {
            return redirect()
                ->route('admin.orders.index')
                ->with('success', 'Удаление доступно только для заказов со статусом ошибки или истечения времени.');
        }

        $order->delete();

        return redirect()->route('admin.orders.index')->with('success', 'Заказ удален');
    }
}
