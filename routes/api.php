
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Authentication: Public
        Route::prefix('auth')
            ->name('auth.')
            ->group(function () {
                Route::post('/login', [AuthController::class, 'login'])
                    ->middleware('throttle:5,1')
                    ->name('login');
            });

        // Protected Admin Routes
        Route::middleware(['auth:sanctum', 'admin'])
            ->group(function () {

                // Authentication
                Route::prefix('auth')
                    ->name('auth.')
                    ->group(function () {
                        Route::get('/me', [AuthController::class, 'me'])
                            ->name('me');

                        Route::post('/logout', [AuthController::class, 'logout'])
                            ->name('logout');
                    });

                // Category Management
                Route::prefix('categories')
                    ->name('categories.')
                    ->controller(CategoryController::class)
                    ->group(function () {
                        Route::get('/trash', 'trash')
                            ->name('trash');

                        Route::patch('/{id}/restore', 'restore')
                            ->name('restore');

                        Route::delete('/{category}/image', 'removeImage')
                            ->name('remove-image');
                    });

                // Category CRUD
                Route::apiResource('categories', CategoryController::class)
                    ->names('categories');

                // Product Management
                Route::prefix('products')
                    ->name('products.')
                    ->controller(ProductController::class)
                    ->group(function () {
                        Route::get('/trash', 'trash')
                            ->name('trash');

                        Route::patch('/{id}/restore', 'restore')
                            ->name('restore');

                        Route::delete('/{id}/force', 'forceDestroy')
                            ->name('force-destroy');

                        Route::post('/{product}/images', 'uploadImages')
                            ->name('upload-images');

                        Route::patch('/{product}/images/{imageId}/primary', 'setPrimaryImage')
                            ->name('set-primary-image');

                        Route::delete('/{product}/images/{imageId}', 'removeImage')
                            ->name('remove-image');
                    });

                // Product CRUD
                Route::apiResource('products', ProductController::class)
                    ->names('products');
            });
    });
