<?php

use App\Http\Controllers\CabinetController;
use App\Http\Controllers\Post\PostCategoryController;
use App\Http\Controllers\Post\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Schema\ExportController;
use App\Http\Controllers\Schema\SchemaController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [SchemaController::class, 'viewer'])->name('dashboard');
    Route::get('/editor', [SchemaController::class, 'editor'])->name('editor')->middleware('can:create_schema');

    Route::get('schemas/{schema}/export', [ExportController::class, 'export']);

    Route::get('/cabinet', [CabinetController::class, 'index'])->name('cabinet');
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');

    Route::get('/{category:slug}/{post:slug}', [PostController::class, 'show'])->name('posts.show');
    Route::get('/posts/{post}', [PostController::class, 'showWithoutCategory'])->name('posts.withoutCategory');
    Route::get('/{category:slug}', [PostCategoryController::class, 'index'])->name('categories.index');
});
