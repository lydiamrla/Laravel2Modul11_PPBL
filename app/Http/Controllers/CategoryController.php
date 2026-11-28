<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json(Category::withCount('books')->latest()->get());
    }

    public function store(StoreCategoryRequest $request)
    {
        $category = Category::create($request->validated());

        return response()->json($category, 201);
    }

    public function show(string $id)
    {
        $category = Category::with('books')->find($id);

        if (!$category) {
            abort(404, 'Kategori tidak ditemukan');
        }

        return response()->json($category);
    }

    public function update(StoreCategoryRequest $request, string $id)
    {
        $category = Category::find($id);

        if (!$category) {
            abort(404, 'Kategori tidak ditemukan');
        }

        $category->update($request->validated());

        return response()->json($category);
    }

    public function destroy(string $id)
    {
        $category = Category::find($id);

        if (!$category) {
            abort(404, 'Kategori tidak ditemukan');
        }

        $category->delete();

        return response()->json(['message' => 'Kategori berhasil dihapus']);
    }
}