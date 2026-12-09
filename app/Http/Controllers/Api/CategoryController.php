<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
    // List active main categories and their subcategories
    public function index()
    {
        $categories = Category::with('subcategories')
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'message' => 'Categories retrieved successfully.',
            'data' => $categories,
        ]);
    }

    // Create a main category or subcategory

    public function store(Request $request)
    {
        $validated = $request->validate([
            'parent_id' => [
                'nullable',
                'uuid',
                'exists:categories,id',
            ],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        // Check parent category
        if (!empty($validated['parent_id'])) {
            if (!Category::whereKey($validated['parent_id'])->exists()) {
                return response()->json([
                    'message' => 'The selected parent category is unavailable.',
                ], 422);
            }
        }

        // Generate a unique slug
        $baseSlug = Str::slug($validated['slug'] ?? $validated['name']);
        $slug = $baseSlug;
        $counter = 1;

        while (Category::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $validated['slug'] = $slug;

        // Upload image before creating category
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')
                ->store('categories', 'public');
        }

        $category = Category::create($validated);

        return response()->json([
            'message' => 'Category created successfully.',
            'data' => $category,
        ], 201);
    }


    // View one active category
    public function show(Category $category)
    {
        $category->load([
            'parent',
            'subcategories',
            'products',
        ]);

        return response()->json([
            'message' => 'Category retrieved successfully.',
            'data' => $category,
        ]);
    }

    // Update an active category
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'parent_id' => [
                'sometimes',
                'nullable',
                'uuid',
                'exists:categories,id',
            ],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'slug')->ignore($category->id),
            ],
            'description' => ['sometimes', 'nullable', 'string'],
            'image' => [
                'sometimes',
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        // Validate the new parent and prevent circular hierarchy
        if (array_key_exists('parent_id', $validated)) {
            $parentId = $validated['parent_id'];

            if ($parentId !== null) {
                $parent = Category::find($parentId);

                if (!$parent) {
                    return response()->json([
                        'message' => 'The selected parent category is unavailable.',
                    ], 422);
                }

                $currentParent = $parent;

                while ($currentParent) {
                    if ($currentParent->id === $category->id) {
                        return response()->json([
                            'message' => 'This change would create a circular category hierarchy.',
                        ], 422);
                    }

                    $currentParent = $currentParent->parent;
                }
            }
        }


        if ($request->hasFile('image')) {

            // Upload the new image first
            $newImage = $request->file('image')
                ->store('categories', 'public');

            // Delete the old image after successful upload
            if ($newImage && $category->image) {
                Storage::disk('public')->delete($category->image);
            }

            $validated['image'] = $newImage;
        }
        $category->update($validated);

        return response()->json([
            'message' => 'Category updated successfully.',
            'data' => $category->fresh(),
        ]);
    }

    // Move a category to Trash (soft delete)
    public function destroy(Category $category)
    {
        if ($category->subcategories()->exists()) {
            return response()->json([
                'message' => 'Cannot move this category to Trash because it still has active subcategories.',
            ], 422);
        }

        if ($category->products()->exists()) {
            return response()->json([
                'message' => 'Cannot move this category to Trash because it still has assigned products.',
            ], 422);
        }

        $category->delete();

        return response()->json([
            'message' => 'Category moved to Trash successfully.',
        ]);
    }

    // List deleted categories
    public function trash()
    {
        $categories = Category::onlyTrashed()
            ->with('parent')
            ->orderByDesc('deleted_at')
            ->get();

        return response()->json([
            'message' => 'Trash retrieved successfully.',
            'data' => $categories,
        ]);
    }

    // Restore a category from Trash
    public function restore(string $id)
    {
        $category = Category::onlyTrashed()->findOrFail($id);

        // Do not restore a subcategory if its parent is still deleted
        if ($category->parent_id !== null) {
            $parent = Category::find($category->parent_id);

            if (!$parent) {
                return response()->json([
                    'message' => 'Restore the parent category first.',
                ], 422);
            }
        }

        $category->restore();

        return response()->json([
            'message' => 'Category restored successfully.',
            'data' => $category->fresh(),
        ]);
    }

    public function removeImage(Category $category)
    {
        if (!$category->image) {
            return response()->json([
                'message' => 'This category has no image.',
            ], 404);
        }

        Storage::disk('public')->delete($category->image);

        $category->update([
            'image' => null,
        ]);

        return response()->json([
            'message' => 'Category image removed successfully.',
        ]);
    }
}
