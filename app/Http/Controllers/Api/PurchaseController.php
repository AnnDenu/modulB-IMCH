<?php

namespace App\Http\Controllers\Api;

use App\Models\Purchase;
use App\Models\Recipe;
use App\Http\Controllers\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PurchaseController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'recipe_id' => ['required', 'integer'],
            'card_number' => ['required', 'string'],
        ]);

        $recipe = Recipe::where('is_published', true)->find($validated['recipe_id']);
        if (! $recipe) {
            return response()->json(['message' => 'Recipe not found'], 404);
        }

        if ((float) $recipe->price <= 0) {
            return response()->json(['message' => 'This recipe is free'], 400);
        }

        $existing = Purchase::where('user_id', $request->user()->id)
            ->where('recipe_id', $recipe->id)
            ->where('status', 'paid')
            ->exists();

        if ($existing) {
            return response()->json(['message' => 'Recipe already purchased'], 409);
        }

        $purchase = Purchase::create([
            'user_id' => $request->user()->id,
            'recipe_id' => $recipe->id,
            'purchase_id' => md5('order-'.$request->user()->id.'-'.$recipe->id.'-'.Str::uuid()),
            'status' => 'pending',
            'expires_at' => Carbon::now()->addMinute(),
        ]);

        if ($validated['card_number'] !== '123456789') {
            $purchase->update(['status' => 'payment_error']);
            return response()->json(['message' => 'Payment failed'], 408);
        }

        return response()->json([
            'purchase_id' => $purchase->purchase_id,
            'status' => $purchase->status,
            'payment_link' => url('/api/webhook?purchase_id='.$purchase->purchase_id.'&status=paid'),
            'expires_at' => $purchase->expires_at?->toISOString(),
        ], 201);
    }

    public function index(Request $request)
    {
        $items = Purchase::with('recipe')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(fn (Purchase $purchase) => [
                'purchase_id' => $purchase->purchase_id,
                'status' => $purchase->status,
                'recipe' => [
                    'id' => $purchase->recipe?->id,
                    'title' => $purchase->recipe?->title,
                    'price' => (float) ($purchase->recipe?->price ?? 0),
                ],
            ]);

        return response()->json(['data' => $items]);
    }

    public function show(Request $request, string $purchaseId)
    {
        $purchase = Purchase::with(['recipe.steps'])
            ->where('user_id', $request->user()->id)
            ->where('purchase_id', $purchaseId)
            ->first();

        if (! $purchase) {
            return response()->json(['message' => 'Purchase not found'], 404);
        }

        $steps = $purchase->recipe?->steps->map(function ($step) {
            return [
                'id' => $step->id,
                'title' => $step->title,
                'description' => $step->description,
            ];
        })->values() ?? collect();

        return response()->json([
            'purchase_id' => $purchase->purchase_id,
            'status' => $purchase->status,
            'recipe' => [
                'id' => $purchase->recipe?->id,
                'title' => $purchase->recipe?->title,
                'steps' => $steps,
            ],
        ]);
    }
}
