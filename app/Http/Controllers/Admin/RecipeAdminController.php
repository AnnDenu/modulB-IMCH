<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class RecipeAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Recipe::with(['category', 'ingredients', 'steps'])
            ->withTrashed()
            ->with(['category', 'ingredients', 'steps']);

        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->string('difficulty'));
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('time_range')) {
            match ($request->input('time_range')) {
                'lt_15' => $query->where('cooking_time', '<=', 15),
                '60_120' => $query->whereBetween('cooking_time', [60, 120]),
                'gt_120' => $query->where('cooking_time', '>', 120),
                default => null,
            };
        }

        if ($request->filled('price_range')) {
            $priceRange = $request->input('price_range');
            if ($priceRange === 'free') {
                $query->where('price', 0);
            } elseif ($priceRange === 'paid') {
                $query->where('price', '>', 0);
            }
        }

        $sort = $request->input('sort', 'new_desc');
        match ($sort) {
            'new_asc' => $query->oldest(),
            'time_asc' => $query->orderBy('cooking_time'),
            'time_desc' => $query->orderByDesc('cooking_time'),
            default => $query->latest(),
        };

        $recipes = $query->paginate(5)->appends($request->query());

        return view('admin.recipes.index', [
            'recipes' => $recipes,
            'categories' => Category::orderBy('title')->get(),
            'currentFilters' => [
                'difficulty' => $request->input('difficulty', ''),
                'time_range' => $request->input('time_range', ''),
                'category_id' => $request->input('category_id', ''),
                'price_range' => $request->input('price_range', ''),
                'sort' => $sort,
            ],
        ]);
    }

    public function create()
    {
        return view('admin.recipes.form', [
            'recipe' => new Recipe(),
            'categories' => Category::orderBy('title')->get(),
            'ingredients' => Ingredient::orderBy('title')->get(),
            'editing' => false,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateRecipe($request);

        DB::transaction(function () use ($request, $validated) {
            $recipe = Recipe::create([
                'user_id' => $request->user()->id,
                'category_id' => $validated['category_id'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'cooking_time' => $validated['cooking_time'],
                'difficulty' => $validated['difficulty'],
                'price' => $validated['price'] ?? 0,
                'is_published' => $request->boolean('is_published'),
            ]);

            $ingredientPayload = $this->buildIngredientPayload($request);
            $recipe->ingredients()->sync($ingredientPayload);

            $this->replaceSteps($recipe, $request);
        });

        return redirect()->route('admin.recipes.index')->with('success', 'Рецепт создан');
    }

    public function edit(Recipe $recipe)
    {
        $recipe->load(['ingredients', 'steps']);

        return view('admin.recipes.form', [
            'recipe' => $recipe,
            'categories' => Category::orderBy('title')->get(),
            'ingredients' => Ingredient::orderBy('title')->get(),
            'editing' => true,
        ]);
    }

    public function update(Request $request, Recipe $recipe)
    {
        $validated = $this->validateRecipe($request);

        DB::transaction(function () use ($request, $recipe, $validated) {
            $recipe->update([
                'category_id' => $validated['category_id'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'cooking_time' => $validated['cooking_time'],
                'difficulty' => $validated['difficulty'],
                'price' => $validated['price'] ?? 0,
                'is_published' => $request->boolean('is_published'),
            ]);

            $ingredientPayload = $this->buildIngredientPayload($request);
            $recipe->ingredients()->sync($ingredientPayload);

            $this->replaceSteps($recipe, $request);
        });

        return redirect()->route('admin.recipes.index')->with('success', 'Рецепт обновлен');
    }

    public function destroy(Recipe $recipe)
    {
        $recipe->delete();

        return redirect()->route('admin.recipes.index')->with('success', 'Рецепт удален');
    }

    private function validateRecipe(Request $request): array
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:20'],
            'description' => ['required', 'string', 'min:50', 'max:250'],
            'cooking_time' => ['required', 'integer', 'min:1'],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'price' => ['nullable', 'numeric', 'min:0'],
            'is_published' => ['nullable', 'boolean'],
            'ingredient_ids' => ['array'],
            'ingredient_ids.*' => ['nullable', 'exists:ingredients,id'],
            'ingredient_amounts' => ['array'],
            'ingredient_amounts.*' => ['nullable', 'numeric', 'min:0'],
            'new_ingredient_titles' => ['array'],
            'new_ingredient_titles.*' => ['nullable', 'string', 'max:20'],
            'new_ingredient_units' => ['array'],
            'new_ingredient_units.*' => ['nullable', Rule::in(['шт', 'л', 'кг', 'мг', 'ст.л'])],
            'new_ingredient_amounts' => ['array'],
            'new_ingredient_amounts.*' => ['nullable', 'numeric', 'min:0'],
            'step_titles' => ['required', 'array'],
            'step_titles.*' => ['nullable', 'string', 'max:40'],
            'step_descriptions' => ['required', 'array'],
            'step_descriptions.*' => ['nullable', 'string', 'max:255'],
        ]);

        $ingredientPayload = $this->buildIngredientPayload($request);
        if (count($ingredientPayload) === 0) {
            throw ValidationException::withMessages([
                'ingredients' => 'Добавьте хотя бы один ингредиент.',
            ]);
        }

        $steps = $this->extractSteps($request);
        if (count($steps) === 0) {
            throw ValidationException::withMessages([
                'steps' => 'Добавьте хотя бы один шаг.',
            ]);
        }

        return $validated;
    }

    private function buildIngredientPayload(Request $request): array
    {
        $payload = [];

        $ids = $request->input('ingredient_ids', []);
        $amounts = $request->input('ingredient_amounts', []);
        foreach ($ids as $index => $id) {
            if (! $id) {
                continue;
            }

            $payload[(int) $id] = ['amount' => $amounts[$index] ?? null];
        }

        $titles = $request->input('new_ingredient_titles', []);
        $units = $request->input('new_ingredient_units', []);
        $newAmounts = $request->input('new_ingredient_amounts', []);

        foreach ($titles as $index => $title) {
            $title = trim((string) $title);
            if ($title === '') {
                continue;
            }

            $unit = $units[$index] ?? null;
            if (! $unit) {
                continue;
            }

            $ingredient = Ingredient::firstOrCreate(
                ['title' => $title],
                ['unit' => $unit]
            );

            $payload[$ingredient->id] = ['amount' => $newAmounts[$index] ?? null];
        }

        return $payload;
    }

    private function extractSteps(Request $request): array
    {
        $titles = $request->input('step_titles', []);
        $descriptions = $request->input('step_descriptions', []);
        $steps = [];

        foreach ($titles as $index => $title) {
            $title = trim((string) $title);
            $description = trim((string) ($descriptions[$index] ?? ''));

            if ($title === '' || $description === '') {
                continue;
            }

            $steps[] = [
                'title' => $title,
                'description' => $description,
                'position' => count($steps) + 1,
            ];
        }

        return $steps;
    }

    private function replaceSteps(Recipe $recipe, Request $request): void
    {
        $steps = $this->extractSteps($request);

        $recipe->steps()->delete();
        foreach ($steps as $step) {
            $recipe->steps()->create($step);
        }
    }
}
