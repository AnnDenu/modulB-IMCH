<?php

namespace App\Http\Controllers\Api;

use App\Models\Purchase;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function handle(Request $request)
    {
        $validated = $request->validate([
            'purchase_id' => ['required', 'string'],
            'status' => ['required', 'string'],
        ]);

        $purchase = Purchase::where('purchase_id', $validated['purchase_id'])->first();
        if (! $purchase) {
            return response()->json(['message' => 'Purchase not found'], 404);
        }

        if ($purchase->status === 'paid') {
            return response()->json(['message' => 'Recipe already purchased'], 409);
        }

        if ($purchase->expires_at && Carbon::now()->greaterThan($purchase->expires_at)) {
            $purchase->update(['status' => 'expired']);
            return response()->json(['message' => 'Time is left'], 419);
        }

        if ($validated['status'] === 'paid') {
            $purchase->update([
                'status' => 'paid',
                'paid_at' => Carbon::now(),
            ]);

            return response()->json(['message' => 'Success']);
        }

        $purchase->update(['status' => 'payment_error']);

        return response()->json(['message' => 'Payment error'], 408);
    }
}
