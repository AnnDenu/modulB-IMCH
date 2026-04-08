<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return Category::orderBy('id', 'desc')->paginate(5);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:40', 'unique:categories,title'],
        ]);

        $category = Category::create($validated);

        return response()->json($category, 201);
    }

    public function show(Category $category)
    {
        return $category;
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:40',
                Rule::unique('categories', 'title')->ignore($category->id),
            ],
        ]);

        $category->update($validated);

        return response()->json($category);
    }

    public function destroy(Category $category)
    {
        if ($category->recipes()->exists()) {
            return response()->json([
                'message' => 'Cannot delete category with recipes',
            ], 422);
        }

        $category->delete();

        return response()->json([
            'message' => 'Category deleted',
        ]);
    }
}
