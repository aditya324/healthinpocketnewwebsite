<?php

use App\Http\Controllers\Api\BestSellingPackageController;
use App\Http\Controllers\Api\CategoryController;
use Illuminate\Support\Facades\Route;

Route::get('/categories', [CategoryController::class, 'index'])->name('api.categories.index');
Route::get('/categories/{category}', [CategoryController::class, 'show'])->name('api.categories.show');
Route::get('/best-selling-packages', [BestSellingPackageController::class, 'index'])->name('api.best-selling-packages.index');
