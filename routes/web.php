<?php

use App\Http\Controllers\Admin\BookChargeController as AdminBookChargeController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\BorrowerController as AdminBorrowerController;
use App\Http\Controllers\Admin\BorrowingController as AdminBorrowingController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FineController as AdminFineController;
use App\Http\Controllers\Admin\LibrarySettingController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ReportExportController as AdminReportExportController;
use App\Http\Controllers\Admin\ReturnController as AdminReturnController;
use App\Http\Controllers\BookCoverController;
use App\Http\Controllers\BookChargeReceiptController;
use App\Http\Controllers\FineReceiptController;
use App\Http\Controllers\Borrower\BookChargeController as BorrowerBookChargeController;
use App\Http\Controllers\Borrower\BorrowingController as BorrowerBorrowingController;
use App\Http\Controllers\Borrower\BrowseBookController;
use App\Http\Controllers\Borrower\DashboardController as BorrowerDashboardController;
use App\Http\Controllers\Borrower\FineController as BorrowerFineController;
use App\Http\Controllers\Borrower\NotificationController as BorrowerNotificationController;
use App\Http\Controllers\BorrowingInspectionImageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$redirectToRoleDashboard = function (Request $request) {
    if ($request->user()->isAdmin()) {
        return to_route('admin.dashboard');
    }

    return to_route('borrower.dashboard');
};

Route::get('/', $redirectToRoleDashboard)
    ->middleware(['auth', 'verified'])
    ->name('home');

Route::get('books/{book}/cover', BookCoverController::class)
    ->middleware('auth')
    ->name('books.cover');

Route::get('dashboard', $redirectToRoleDashboard)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::post('session/activity', function (Request $request) {
    return response()->json([
        'lastActivityAt' => $request->user()?->last_activity_at?->timestamp,
    ]);
})->name('session.activity');

Route::post('session/expire', function (Request $request) {
    return response()->json([
        'lastActivityAt' => $request->user()?->last_activity_at?->timestamp,
    ]);
})->name('session.expire');

Route::get('borrowings/inspection-images/{inspectionImage}', [BorrowingInspectionImageController::class, 'show'])
    ->middleware(['auth', 'verified'])
    ->name('borrowings.inspection-images.show');

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('books', BookController::class)
            ->except(['create', 'show', 'edit']);
        Route::post('books/{book}/restore', [BookController::class, 'restore'])->name('books.restore');

        Route::resource('categories', CategoryController::class)
            ->except(['create', 'show', 'edit']);

        Route::get('borrowers', [AdminBorrowerController::class, 'index'])->name('borrowers.index');
        Route::get('borrowers/{borrower}', [AdminBorrowerController::class, 'show'])->name('borrowers.show');
        Route::post('borrowers/{borrower}/toggle-status', [AdminBorrowerController::class, 'toggleStatus'])->name('borrowers.toggle-status');
        Route::delete('borrowers/{borrower}', [AdminBorrowerController::class, 'destroy'])->name('borrowers.destroy');
        Route::post('borrowers/{borrower}/reset-password', [AdminBorrowerController::class, 'resetPassword'])->name('borrowers.reset-password');

        Route::get('borrowings', [AdminBorrowingController::class, 'index'])->name('borrowings.index');
        Route::get('active-borrowings', [AdminBorrowingController::class, 'active'])->name('borrowings.active');
        Route::post('borrowings/{borrowing}/approve', [AdminBorrowingController::class, 'approve'])->name('borrowings.approve');
        Route::post('borrowings/{borrowing}/reject', [AdminBorrowingController::class, 'reject'])->name('borrowings.reject');

        Route::get('returns', [AdminReturnController::class, 'index'])->name('returns.index');
        Route::post('returns/{borrowing}/confirm', [AdminReturnController::class, 'confirm'])->name('returns.confirm');

        Route::get('fines', [AdminFineController::class, 'index'])->name('fines.index');
        Route::post('fines/{fine}/pay', [AdminFineController::class, 'markPaid'])->name('fines.pay');
        Route::get('fines/{fine}/receipt', [FineReceiptController::class, 'show'])->name('fines.receipt');
        Route::get('fines/{fine}/receipt/download', [FineReceiptController::class, 'downloadPdf'])->name('fines.receipt.download');

        Route::get('charges', [AdminBookChargeController::class, 'index'])->name('charges.index');
        Route::post('charges/{charge}/pay', [AdminBookChargeController::class, 'markPaid'])->name('charges.pay');
        Route::get('charges/{charge}/receipt', [BookChargeReceiptController::class, 'show'])->name('charges.receipt');
        Route::get('charges/{charge}/receipt/download', [BookChargeReceiptController::class, 'downloadPdf'])->name('charges.receipt.download');

        Route::get('reports/preview', [AdminReportExportController::class, 'preview'])->name('reports.preview');
        Route::get('reports/export', [AdminReportExportController::class, 'export'])->name('reports.export');
        Route::get('reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('settings', [LibrarySettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [LibrarySettingController::class, 'update'])->name('settings.update');
        Route::post('notifications/{notification}/open', [AdminNotificationController::class, 'open'])->name('notifications.open');
        Route::post('notifications/{notification}/read', [AdminNotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('notifications/read-all', [AdminNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    });

Route::middleware(['auth', 'verified', 'role:borrower'])
    ->prefix('borrower')
    ->name('borrower.')
    ->group(function () {
        Route::get('dashboard', [BorrowerDashboardController::class, 'index'])->name('dashboard');

        Route::get('books', [BrowseBookController::class, 'index'])->name('books.index');
        Route::get('borrowings', [BorrowerBorrowingController::class, 'index'])->name('borrowings.index');
        Route::get('history', [BorrowerBorrowingController::class, 'history'])->name('history.index');
        Route::post('borrowings', [BorrowerBorrowingController::class, 'store'])->name('borrowings.store');
        Route::post('borrowings/{borrowing}/return-request', [BorrowerBorrowingController::class, 'requestReturn'])->name('borrowings.return-request');
        Route::delete('borrowings/{borrowing}', [BorrowerBorrowingController::class, 'destroy'])->name('borrowings.destroy');
        Route::get('fines', [BorrowerFineController::class, 'index'])->name('fines.index');
        Route::get('fines/{fine}/receipt', [FineReceiptController::class, 'show'])->name('fines.receipt');
        Route::get('fines/{fine}/receipt/download', [FineReceiptController::class, 'downloadPdf'])->name('fines.receipt.download');
        Route::get('charges', [BorrowerBookChargeController::class, 'index'])->name('charges.index');
        Route::get('charges/{charge}/receipt', [BookChargeReceiptController::class, 'show'])->name('charges.receipt');
        Route::get('charges/{charge}/receipt/download', [BookChargeReceiptController::class, 'downloadPdf'])->name('charges.receipt.download');
        Route::get('notifications', [BorrowerNotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/{notification}/read', [BorrowerNotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('notifications/read-all', [BorrowerNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    });

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
