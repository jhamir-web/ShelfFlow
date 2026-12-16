<?php

namespace App\Http\Controllers;

use App\Models\BookCharge;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class BookChargeReceiptController extends Controller
{
    public function show(Request $request, BookCharge $charge): View
    {
        return view('receipts.book-charge', [
            'charge' => $this->authorizedPaidCharge($request, $charge),
            'isPdf' => false,
        ]);
    }

    public function downloadPdf(Request $request, BookCharge $charge): Response
    {
        $charge = $this->authorizedPaidCharge($request, $charge);

        return Pdf::loadView('receipts.book-charge', [
            'charge' => $charge,
            'isPdf' => true,
        ])
            ->setPaper('a4')
            ->download("receipt-{$charge->payment->receipt_number}.pdf");
    }

    private function authorizedPaidCharge(Request $request, BookCharge $charge): BookCharge
    {
        abort_unless(
            $request->user()->isAdmin() || $charge->user_id === $request->user()->id,
            403
        );

        abort_unless(
            $charge->status === BookCharge::STATUS_PAID && $charge->payment()->exists(),
            404
        );

        return $charge->load([
            'user:id,name,email',
            'book:id,title,isbn',
            'borrowing:id,borrower_name,borrower_email',
            'payment:id,charge_id,receipt_number,amount,payment_reference,paid_at',
        ]);
    }
}
