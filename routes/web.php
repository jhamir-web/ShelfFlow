<?php

use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\CategoryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function (Request $request) {
    if ($request->user()->isAdmin()) {
        return to_route('admin.dashboard');
    }

    return to_route('borrower.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('dashboard', function () {
            return Inertia::render('admin/Dashboard');
        })->name('dashboard');

        Route::resource('books', BookController::class)
            ->except(['create', 'show', 'edit']);

        Route::resource('categories', CategoryController::class)
            ->except(['create', 'show', 'edit']);
    });

Route::middleware(['auth', 'verified', 'role:borrower'])
    ->prefix('borrower')
    ->name('borrower.')
    ->group(function () {
        Route::get('dashboard', function () {
            return Inertia::render('borrower/Dashboard');
        })->name('dashboard');
    });

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
