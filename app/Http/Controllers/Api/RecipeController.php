<?php

namespace App\Http\Controllers\Api;

use App\Models\Recipe;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecipeController extends Controller
{
    public function index()
    {
        $query = Recipe::withTrashed()->with(['category', 'ingredients', 'steps'])->latest();

        if (request()->filled('difficulty')) {
            $query->where('difficulty', request('difficulty'));
        }

        if (request()->filled('category_id')) {
            $query->where('category_id', request('category_id'));
        }

        return $query->paginate(5);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:20'],
            'description' => ['required', 'string', 'min:50', 'max:250'],
            'cooking_time' => ['required', 'integer', 'min:1'],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'price' => ['nullable', 'numeric', 'min:0'],
            'is_published' => ['nullable', 'boolean'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'ingredient_ids' => ['required', 'array', 'min:1'],
            'ingredient_ids.*' => ['exists:ingredients,id'],
        ]);

        $recipe = Recipe::create([
            ...$validated,
            'user_id' => $request->user()->id,
            'is_published' => (bool)($validated['is_published'] ?? false),
            'price' => $validated['price'] ?? 0,
        ]);

        $recipe->ingredients()->sync($validated['ingredient_ids']);

        return response()->json($recipe->load(['category', 'ingredients', 'steps']), 201);
    }

    public function show(Recipe $recipe)
    {
        return $recipe->load(['category', 'ingredients', 'steps']);
    }

    public function update(Request $request, Recipe $recipe)
    {
        $validated = $request->validate([
            'category_id' => ['sometimes', 'exists:categories,id'],
            'title' => ['sometimes', 'string', 'max:20'],
            'description' => ['sometimes', 'string', 'min:50', 'max:250'],
            'cooking_time' => ['sometimes', 'integer', 'min:1'],
            'difficulty' => ['sometimes', Rule::in(['easy', 'medium', 'hard'])],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'is_published' => ['sometimes', 'boolean'],
            'image_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'ingredient_ids' => ['sometimes', 'array', 'min:1'],
            'ingredient_ids.*' => ['exists:ingredients,id'],
        ]);

        $recipe->update($validated);

        if (array_key_exists('ingredient_ids', $validated)) {
            $recipe->ingredients()->sync($validated['ingredient_ids']);
        }

        return response()->json($recipe->load(['category', 'ingredients', 'steps']));
    }

    public function destroy(Recipe $recipe)
    {
        $recipe->delete();

        return response()->json([
            'message' => 'Recipe moved to trash',
        ]);
    }

    public function restore(int $id)
    {
        $recipe = Recipe::withTrashed()->findOrFail($id);
        $recipe->restore();

        return response()->json([
            'message' => 'Recipe restored',
        ]);
    }

    public function forceDelete(int $id)
    {
        $recipe = Recipe::withTrashed()->findOrFail($id);
        $recipe->forceDelete();

        return response()->json([
            'message' => 'Recipe permanently deleted',
        ]);
    }
}
