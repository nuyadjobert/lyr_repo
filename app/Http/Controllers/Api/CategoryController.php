<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\CustomIdGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
    public function store(
        CategoryRequest $request,
        CustomIdGenerator $idGenerator
    ) {
        $validated = $request->validated();

        // Check parent category
        if (!empty($validated['parent_id'])) {
            if (!Category::whereKey($validated['parent_id'])->exists()) {
                return response()->json([
                    'message' => 'The selected parent category is unavailable.',
                ], 422);
            }
        }

        // Generate a unique slug
        $baseSlug = Str::slug(
            $validated['slug'] ?? $validated['name']
        );

        $slug = $baseSlug;
        $counter = 1;

        while (Category::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $validated['slug'] = $slug;

        // Generate custom category code
        $validated['category_code'] = $idGenerator->generate(
            'category',
            'CAT'
        );

        // Upload category image
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')
                ->store('categories', 'public');
        }

        // Create category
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
    public function update(
        CategoryRequest $request,
        Category $category
    ) {
        $validated = $request->validated();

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

                // Check parent hierarchy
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

        // Replace category image if a new image is uploaded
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

        // Update category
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

    // Remove category image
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
