<?php

namespace App\Http\Controllers\Api;

use App\Models\Favorite;
use App\Models\Recipe;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $favorites = Favorite::with('recipe.category')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(function (Favorite $favorite) {
                return [
                    'recipe_id' => $favorite->recipe_id,
                    'title' => $favorite->recipe?->title,
                    'price' => (float) ($favorite->recipe?->price ?? 0),
                    'category' => $favorite->recipe?->category?->title,
                ];
            });

        return response()->json(['data' => $favorites]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'recipe_id' => ['required', 'integer'],
        ]);

        $recipe = Recipe::where('is_published', true)->find($validated['recipe_id']);
        if (! $recipe) {
            return response()->json(['message' => 'Recipe not found'], 404);
        }

        $exists = Favorite::where('user_id', $request->user()->id)
            ->where('recipe_id', $recipe->id)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Recipe already in favorites'], 409);
        }

        Favorite::create([
            'user_id' => $request->user()->id,
            'recipe_id' => $recipe->id,
        ]);

        return response()->json(['message' => 'Added to favorites'], 201);
    }

    public function destroy(Request $request, int $recipeId)
    {
        $favorite = Favorite::where('user_id', $request->user()->id)
            ->where('recipe_id', $recipeId)
            ->first();

        if (! $favorite) {
            return response()->json(['message' => 'Favorite not found'], 404);
        }

        $favorite->delete();

        return response()->json(['message' => 'Removed from favorites']);
    }
}
