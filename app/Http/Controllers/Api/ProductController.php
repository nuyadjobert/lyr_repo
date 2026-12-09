<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Models\Category;
use App\Services\CustomIdGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /**
     * Display all products.
     */
    public function index()
    {
        $products = Product::with([
            'category',
            'images',
        ])
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'message' => 'Products retrieved successfully.',
            'data' => $products,
        ]);
    }

    /**
     * Display a specific product.
     */
    public function show(Product $product)
    {
        $product->load([
            'category',
            'images',
        ]);

        return response()->json([
            'message' => 'Product retrieved successfully.',
            'data' => $product,
        ]);
    }

    /**
     * Store a new product.
     */
    public function store(
        ProductRequest $request,
        CustomIdGenerator $idGenerator
    ) {
        $validated = $request->validated();

        // Ensure the selected category is an active subcategory.
        $category = Category::where('id', $validated['category_id'])
            ->whereNotNull('parent_id')
            ->where('is_active', true)
            ->first();

        if (!$category) {
            return response()->json([
                'message' => 'Please select a valid active subcategory.',
            ], 422);
        }

        // Generate a unique slug.
        $baseSlug = Str::slug(
            $validated['slug'] ?? $validated['name']
        );

        $slug = $baseSlug;
        $counter = 1;

        while (
            Product::withTrashed()
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $validated['slug'] = $slug;

        // Generate custom product code.
        $validated['product_code'] = $idGenerator->generate(
            'product',
            'PRD'
        );

        // Create the product.
        $product = Product::create($validated);

        return response()->json([
            'message' => 'Product created successfully.',
            'data' => $product->load([
                'category',
                'images',
            ]),
        ], 201);
    }

    /**
     * Update an existing product.
     */
    public function update(
        ProductRequest $request,
        Product $product
    ) {
        $validated = $request->validated();

        // Validate the selected category if provided.
        if (isset($validated['category_id'])) {
            $category = Category::where('id', $validated['category_id'])
                ->whereNotNull('parent_id')
                ->where('is_active', true)
                ->first();

            if (!$category) {
                return response()->json([
                    'message' => 'Please select a valid active subcategory.',
                ], 422);
            }
        }

        // Generate a unique slug if the name changes
        // without a supplied slug.
        if (
            !isset($validated['slug']) &&
            isset($validated['name']) &&
            $validated['name'] !== $product->name
        ) {
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug;
            $counter = 1;

            while (
                Product::withTrashed()
                    ->where('slug', $slug)
                    ->where('id', '!=', $product->id)
                    ->exists()
            ) {
                $slug = $baseSlug . '-' . $counter++;
            }

            $validated['slug'] = $slug;
        }

        // Update the product.
        $product->update($validated);

        return response()->json([
            'message' => 'Product updated successfully.',
            'data' => $product->fresh()->load([
                'category',
                'images',
            ]),
        ]);
    }

    /**
     * Move a product to Trash.
     */
    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json([
            'message' => 'Product moved to Trash successfully.',
        ]);
    }

    /**
     * Display products in Trash.
     */
    public function trash()
    {
        $products = Product::onlyTrashed()
            ->with([
                'category',
                'images',
            ])
            ->orderByDesc('deleted_at')
            ->get();

        return response()->json([
            'message' => 'Trash products retrieved successfully.',
            'data' => $products,
        ]);
    }

    /**
     * Restore a product from Trash.
     */
    public function restore(string $id)
    {
        $product = Product::onlyTrashed()
            ->with('category')
            ->find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Product not found in Trash.',
            ], 404);
        }

        // Ensure the product's category is still active.
        if (
            !$product->category ||
            !$product->category->is_active ||
            $product->category->parent_id === null
        ) {
            return response()->json([
                'message' => 'Cannot restore this product because its subcategory is unavailable or inactive.',
            ], 422);
        }

        $product->restore();

        return response()->json([
            'message' => 'Product restored successfully.',
            'data' => $product->fresh()->load([
                'category',
                'images',
            ]),
        ]);
    }

    /**
     * Upload multiple images for a product.
     */
    public function uploadImages(Request $request, Product $product)
    {
        $validated = $request->validate([
            'images' => [
                'required',
                'array',
                'min:1',
                'max:10',
            ],
            'images.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $uploadedImages = [];

        // Check if the product already has a primary image.
        $hasPrimaryImage = $product->images()
            ->where('is_primary', true)
            ->exists();

        foreach ($validated['images'] as $index => $image) {

            // Store the image in public storage.
            $imagePath = $image->store(
                'products/' . $product->id,
                'public'
            );

            // Create the image record.
            $productImage = $product->images()->create([
                'image_path' => $imagePath,
                'alt_text' => $product->name,
                'sort_order' => $product->images()->count(),
                'is_primary' => !$hasPrimaryImage && $index === 0,
            ]);

            $uploadedImages[] = $productImage;
        }

        return response()->json([
            'message' => 'Product images uploaded successfully.',
            'data' => $uploadedImages,
        ], 201);
    }

    /**
     * Set a product image as the primary image.
     */
    public function setPrimaryImage(Product $product, string $imageId)
    {
        $image = $product->images()
            ->where('id', $imageId)
            ->first();

        if (!$image) {
            return response()->json([
                'message' => 'Product image not found.',
            ], 404);
        }

        // Remove primary status from all product images.
        $product->images()->update([
            'is_primary' => false,
        ]);

        // Set the selected image as primary.
        $image->update([
            'is_primary' => true,
        ]);

        return response()->json([
            'message' => 'Primary image updated successfully.',
            'data' => $image->fresh(),
        ]);
    }

    /**
     * Remove a product image.
     */
    public function removeImage(Product $product, string $imageId)
    {
        $image = $product->images()
            ->where('id', $imageId)
            ->first();

        if (!$image) {
            return response()->json([
                'message' => 'Product image not found.',
            ], 404);
        }

        DB::transaction(function () use ($product, $image) {

            // Delete the image file.
            Storage::disk('public')->delete($image->image_path);

            // Delete the database record.
            $image->delete();

            // If the removed image was primary, select another image.
            if ($image->is_primary) {
                $nextImage = $product->images()
                    ->orderBy('sort_order')
                    ->first();

                if ($nextImage) {
                    $nextImage->update([
                        'is_primary' => true,
                    ]);
                }
            }
        });

        return response()->json([
            'message' => 'Product image removed successfully.',
        ]);
    }

    /**
     * Permanently delete a product from Trash.
     */
    public function forceDestroy(string $id)
    {
        // Find the product in Trash, including its images.
        $product = Product::onlyTrashed()
            ->with('images')
            ->find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Product not found in Trash.',
            ], 404);
        }

        // Collect image paths before deleting database records.
        $imagePaths = $product->images
            ->pluck('image_path')
            ->toArray();

        // Permanently delete the product.
        // Product image records are deleted through the foreign key cascade.
        $product->forceDelete();

        // Delete the actual image files after successful database deletion.
        if (!empty($imagePaths)) {
            Storage::disk('public')->delete($imagePaths);
        }

        return response()->json([
            'message' => 'Product permanently deleted successfully.',
        ]);
    }
}
