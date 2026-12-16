<?php

namespace App\Http\Controllers;

use App\Models\BorrowingInspectionImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BorrowingInspectionImageController extends Controller
{
    public function show(Request $request, BorrowingInspectionImage $inspectionImage): BinaryFileResponse
    {
        abort_unless(
            $request->user()->isAdmin() || $inspectionImage->borrowing()->where('user_id', $request->user()->id)->exists(),
            403
        );

        $disk = Storage::disk('local');
        abort_unless($disk->exists($inspectionImage->path), 404);

        return response()->file($disk->path($inspectionImage->path), [
            'Content-Type' => $inspectionImage->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
