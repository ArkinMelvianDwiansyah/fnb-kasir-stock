<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\CategoryIcon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $categories = Category::withCount('products')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $categoryIcons = CategoryIcon::all();

        return view('categories.index', compact('categories', 'categoryIcons'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateCategory($request);
        $validated['slug'] = Str::slug($validated['name']);

        $category = Category::create($validated);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'category' => $category,
                'message' => 'Kategori berhasil ditambahkan.'
            ]);
        }

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $validated = $this->validateCategory($request, $category);
        $validated['slug'] = Str::slug($validated['name']);

        $category->update($validated);
        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->count() > 0) {
            return back()->with('error', 'Kategori tidak bisa dihapus karena sedang digunakan oleh ' . $category->products()->count() . ' produk.');
        }

        $category->delete();
        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    /**
     * Validate category payload consistently for store and update.
     */
    private function validateCategory(Request $request, ?Category $category = null): array
    {
        $uniqueRule = 'required|string|max:100|unique:categories,name' . ($category ? ',' . $category->id : '');

        $validated = $request->validate([
            'name' => $uniqueRule,
            'icon' => ['nullable', 'string', 'max:50', Rule::in(CategoryIcon::keys())],
        ]);

        $validated['icon'] = ! empty($validated['icon']) ? $validated['icon'] : null;

        return $validated;
    }
}
