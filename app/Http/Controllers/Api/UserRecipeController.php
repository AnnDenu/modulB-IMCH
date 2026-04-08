<?php

namespace App\Http\Controllers\Api;

use App\Models\Recipe;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class UserRecipeController extends Controller
{
    public function index(Request $request)
    {
        $query = Recipe::query()
            ->where('is_published', true)
            ->with(['category', 'ingredients', 'steps']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->string('difficulty'));
        }

        if ($request->filled('time_min')) {
            $query->where('cooking_time', '>=', (int) $request->input('time_min'));
        }

        if ($request->filled('time_max')) {
            $query->where('cooking_time', '<=', (int) $request->input('time_max'));
        }

        if ($request->filled('price_min')) {
            $query->where('price', '>=', (float) $request->input('price_min'));
        }

        if ($request->filled('price_max')) {
            $query->where('price', '<=', (float) $request->input('price_max'));
        }

        $sort = $request->input('sort', 'new_desc');
        match ($sort) {
            'new_asc' => $query->oldest(),
            'time_asc' => $query->orderBy('cooking_time'),
            'time_desc' => $query->orderByDesc('cooking_time'),
            default => $query->latest(),
        };

        $perPage = max(1, min(50, (int) $request->input('per_page', 5)));
        $paginator = $query->paginate($perPage)->appends($request->query());

        $paginator->getCollection()->transform(function (Recipe $recipe) {
            return $this->recipePayload($recipe);
        });

        return response()->json($paginator);
    }

    public function show(int $id)
    {
        $recipe = Recipe::where('is_published', true)
            ->with(['category', 'ingredients', 'steps'])
            ->find($id);

        if (! $recipe) {
            return response()->json(['message' => 'Recipe not found'], 404);
        }

        return response()->json($this->recipePayload($recipe, true));
    }

    private function recipePayload(Recipe $recipe, bool $detailed = false): array
    {
        $base = [
            'id' => $recipe->id,
            'title' => $recipe->title,
            'description' => $recipe->description,
            'difficulty' => $recipe->difficulty,
            'price' => (float) $recipe->price,
            'cooking_time' => $recipe->cooking_time,
            'formatted_time' => $this->formatCookingTime((int) $recipe->cooking_time),
            'category' => [
                'id' => $recipe->category?->id,
                'title' => $recipe->category?->title,
            ],
            'image' => $recipe->image_path,
            'created_at' => $recipe->created_at,
        ];

        if ($detailed) {
            $base['ingredients'] = $recipe->ingredients->map(fn ($ingredient) => [
                'id' => $ingredient->id,
                'title' => $ingredient->title,
                'unit' => $ingredient->unit,
                'amount' => $ingredient->pivot?->amount,
            ])->values();

            $base['steps'] = $recipe->steps->map(fn ($step) => [
                'id' => $step->id,
                'title' => $step->title,
                'description' => $step->description,
                'position' => $step->position,
            ])->values();
        }

        return $base;
    }

    private function formatCookingTime(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        if ($hours === 0) {
            return $mins.' минут';
        }

        if ($mins === 0) {
            return $hours.' '.($hours === 1 ? 'час' : 'часа');
        }

        return $hours.' '.($hours === 1 ? 'час' : 'часа').' '.$mins.' минут';
    }
}
