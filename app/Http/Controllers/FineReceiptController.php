<?php

namespace App\Http\Controllers;

use App\Models\Fine;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class FineReceiptController extends Controller
{
    public function show(Request $request, Fine $fine): View
    {
        $fine = $this->authorizedPaidFine($request, $fine);

        return view('receipts.fine', [
            'fine' => $fine,
            'receiptNumber' => $this->receiptNumber($fine),
            'isPdf' => false,
        ]);
    }

    public function downloadPdf(Request $request, Fine $fine): Response
    {
        $fine = $this->authorizedPaidFine($request, $fine);
        $receiptNumber = $this->receiptNumber($fine);

        return Pdf::loadView('receipts.fine', [
            'fine' => $fine,
            'receiptNumber' => $receiptNumber,
            'isPdf' => true,
        ])
            ->setPaper('a4')
            ->download("receipt-{$receiptNumber}.pdf");
    }

    private function authorizedPaidFine(Request $request, Fine $fine): Fine
    {
        abort_unless(
            $request->user()->isAdmin() || $fine->user_id === $request->user()->id,
            403
        );

        abort_unless(
            $fine->status === Fine::STATUS_PAID && $fine->paid_at !== null,
            404
        );

        return $fine->load([
            'user:id,name,email',
            'borrowing:id,borrower_name,borrower_email,book_id',
            'borrowing.book:id,title,isbn',
            'recorder:id,name',
        ]);
    }

    private function receiptNumber(Fine $fine): string
    {
        return sprintf('SF-FINE-%s-%06d', $fine->paid_at->format('Ymd'), $fine->id);
    }
}
