<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class LookupController extends Controller
{
    public function subcategories(Category $category): JsonResponse
    {
        $subcategories = $category->subcategories()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'default_specialty']);

        return response()->json([
            'subcategories' => $subcategories,
        ]);
    }
}
