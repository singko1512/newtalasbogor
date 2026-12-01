<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Department;
use App\Models\Subcategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->with(['subcategories' => fn ($q) => $q->withCount('tickets')->orderBy('name')])
            ->withCount('tickets')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $departments = Department::query()
            ->withCount(['users', 'tickets'])
            ->orderBy('name')
            ->get();

        return view('staff.categories.index', compact('categories', 'departments'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        Category::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'Kategori layanan berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:categories,name,'.$category->id],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Kategori layanan berhasil diperbarui.');
    }

    public function storeSubcategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'default_specialty' => ['nullable', 'string', 'max:100'],
        ]);

        Subcategory::query()->updateOrCreate(
            [
                'category_id' => $validated['category_id'],
                'slug' => Str::slug($validated['name']),
            ],
            [
                'name' => $validated['name'],
                'default_specialty' => $validated['default_specialty'] ?? null,
                'is_active' => true,
            ]
        );

        return back()->with('success', 'Subkategori layanan berhasil ditambahkan.');
    }

    public function toggleSubcategory(Subcategory $subcategory): RedirectResponse
    {
        $subcategory->update(['is_active' => ! $subcategory->is_active]);

        return back()->with('success', 'Status subkategori berhasil diubah.');
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:150'],
        ]);

        Department::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'location' => $validated['location'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Unit kerja baru berhasil ditambahkan.');
    }

    public function toggleDepartment(Department $department): RedirectResponse
    {
        $department->update(['is_active' => ! $department->is_active]);

        return back()->with('success', 'Status unit kerja berhasil diperbarui.');
    }
}
