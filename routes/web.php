<?php

use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\BorrowingController as AdminBorrowingController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\FineController as AdminFineController;
use App\Http\Controllers\Admin\ReturnController as AdminReturnController;
use App\Http\Controllers\BookCoverController;
use App\Http\Controllers\Borrower\BorrowingController as BorrowerBorrowingController;
use App\Http\Controllers\Borrower\BrowseBookController;
use App\Http\Controllers\Borrower\FineController as BorrowerFineController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('books/{book}/cover', BookCoverController::class)
    ->middleware('auth')
    ->name('books.cover');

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

        Route::get('borrowings', [AdminBorrowingController::class, 'index'])->name('borrowings.index');
        Route::post('borrowings/{borrowing}/approve', [AdminBorrowingController::class, 'approve'])->name('borrowings.approve');
        Route::post('borrowings/{borrowing}/reject', [AdminBorrowingController::class, 'reject'])->name('borrowings.reject');

        Route::get('returns', [AdminReturnController::class, 'index'])->name('returns.index');
        Route::post('returns/{borrowing}/confirm', [AdminReturnController::class, 'confirm'])->name('returns.confirm');

        Route::get('fines', [AdminFineController::class, 'index'])->name('fines.index');
        Route::post('fines/{fine}/pay', [AdminFineController::class, 'markPaid'])->name('fines.pay');
    });

Route::middleware(['auth', 'verified', 'role:borrower'])
    ->prefix('borrower')
    ->name('borrower.')
    ->group(function () {
        Route::get('dashboard', function () {
            return Inertia::render('borrower/Dashboard');
        })->name('dashboard');

        Route::get('books', [BrowseBookController::class, 'index'])->name('books.index');
        Route::get('borrowings', [BorrowerBorrowingController::class, 'index'])->name('borrowings.index');
        Route::post('borrowings', [BorrowerBorrowingController::class, 'store'])->name('borrowings.store');
        Route::post('borrowings/{borrowing}/return-request', [BorrowerBorrowingController::class, 'requestReturn'])->name('borrowings.return-request');
        Route::delete('borrowings/{borrowing}', [BorrowerBorrowingController::class, 'destroy'])->name('borrowings.destroy');
        Route::get('fines', [BorrowerFineController::class, 'index'])->name('fines.index');
    });

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
