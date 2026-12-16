<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookCharge;
use App\Models\BookChargePayment;
use App\Models\Borrowing;
use App\Models\Fine;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;
use ZipArchive;

class ReportExportController extends Controller
{
    private const PREVIEW_LIMIT = 50;

    public function preview(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['borrowings', 'returned', 'overdue', 'damaged-lost', 'charges', 'payments', 'outstanding'])],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);
        $start = isset($validated['start_date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['start_date'], 'Asia/Manila')->startOfDay()
            : null;
        $end = isset($validated['end_date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['end_date'], 'Asia/Manila')->endOfDay()
            : null;

        $report = $this->buildReport($validated['type'], $start, $end, self::PREVIEW_LIMIT);

        return response()->json([
            'title' => $report['title'],
            'headers' => $report['headers'],
            'rows' => array_slice($report['rows'], 0, self::PREVIEW_LIMIT),
            'previewLimit' => self::PREVIEW_LIMIT,
        ]);
    }

    public function export(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['borrowings', 'returned', 'overdue', 'damaged-lost', 'charges', 'payments', 'outstanding'])],
            'format' => ['required', Rule::in(['csv', 'xlsx', 'pdf'])],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);
        $start = isset($validated['start_date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['start_date'], 'Asia/Manila')->startOfDay()
            : null;
        $end = isset($validated['end_date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['end_date'], 'Asia/Manila')->endOfDay()
            : null;

        $report = $this->buildReport($validated['type'], $start, $end);
        $report['generatedAt'] = now('Asia/Manila')->format('M d, Y h:i A');
        $report['dateRange'] = $this->dateRangeLabel($start, $end);
        $report['recordCount'] = count($report['rows']);
        $amountColumns = collect($report['headers'])
            ->filter(fn ($header) => str_contains(strtolower($header), 'amount'))
            ->keys();
        $report['totalAmount'] = collect($report['rows'])
            ->sum(fn ($row) => $amountColumns->sum(fn ($index) => is_numeric($row[$index] ?? null) ? (float) $row[$index] : 0));

        $filename = 'shelfflow-'.$validated['type'].'-report-'.now()->format('Ymd-His');

        return match ($validated['format']) {
            'csv' => $this->downloadCsv($report, "{$filename}.csv"),
            'xlsx' => $this->downloadXlsx($report, "{$filename}.xlsx"),
            'pdf' => Pdf::loadView('reports.export-pdf', ['report' => $report])
                ->setPaper('a4', 'landscape')
                ->download("{$filename}.pdf"),
        };
    }

    private function buildReport(string $type, ?Carbon $start, ?Carbon $end, ?int $limit = null): array
    {
        $date = fn (?Carbon $value) => $value?->timezone('Asia/Manila')->format('Y-m-d H:i') ?? '';
        $borrowerName = fn ($record) => $record->user?->name ?? $record->borrower_name ?? $record->borrowing?->borrower_name ?? 'Deleted borrower';
        $bookTitle = fn ($record) => $record->book?->title ?? 'Deleted book';

        if ($type === 'borrowings') {
            $query = Borrowing::query()
                ->select([
                    'id', 'user_id', 'borrower_name', 'book_id', 'status', 'return_status',
                    'condition', 'requested_at', 'due_date', 'returned_at',
                ])
                ->with(['user:id,name', 'book:id,title,isbn'])
                ->when($start, fn ($q) => $q->where('requested_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('requested_at', '<=', $end))
                ->latest('requested_at');

            return $this->mapReport($query, 'Borrowing Transactions', [
                'ID', 'Borrower', 'Book', 'ISBN', 'Status', 'Return Status', 'Condition', 'Requested', 'Due Date', 'Returned',
            ], fn (Borrowing $b) => [
                $b->id, $borrowerName($b), $bookTitle($b), $b->book?->isbn ?? '', $b->status,
                $b->return_status, $b->condition ?? '', $date($b->requested_at), $date($b->due_date), $date($b->returned_at),
            ], $limit);
        }

        if ($type === 'returned') {
            $query = Borrowing::query()
                ->select(['id', 'user_id', 'borrower_name', 'book_id', 'condition', 'inspection_notes', 'returned_at'])
                ->with(['user:id,name', 'book:id,title,isbn'])
                ->where('status', Borrowing::STATUS_RETURNED)
                ->when($start, fn ($q) => $q->where('returned_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('returned_at', '<=', $end))
                ->latest('returned_at');

            return $this->mapReport($query, 'Returned Books', [
                'ID', 'Borrower', 'Book', 'ISBN', 'Condition', 'Inspection Notes', 'Returned',
            ], fn (Borrowing $b) => [
                $b->id, $borrowerName($b), $bookTitle($b), $b->book?->isbn ?? '', $b->condition ?? '',
                $b->inspection_notes ?? '', $date($b->returned_at),
            ], $limit);
        }

        if ($type === 'overdue') {
            $query = Borrowing::query()
                ->select(['id', 'user_id', 'borrower_name', 'book_id', 'due_date'])
                ->with(['user:id,name', 'book:id,title,isbn'])
                ->where('status', Borrowing::STATUS_APPROVED)
                ->whereNotNull('due_date')
                ->where('due_date', '<', now('Asia/Manila')->startOfDay())
                ->when($start, fn ($q) => $q->where('due_date', '>=', $start))
                ->when($end, fn ($q) => $q->where('due_date', '<=', $end))
                ->orderBy('due_date');

            return $this->mapReport($query, 'Overdue Books', [
                'ID', 'Borrower', 'Book', 'ISBN', 'Due Date', 'Days Overdue',
            ], fn (Borrowing $b) => [
                $b->id, $borrowerName($b), $bookTitle($b), $b->book?->isbn ?? '', $date($b->due_date),
                max(0, $b->due_date->copy()->startOfDay()->diffInDays(now('Asia/Manila')->startOfDay())),
            ], $limit);
        }

        if ($type === 'damaged-lost') {
            $query = Borrowing::query()
                ->select(['id', 'user_id', 'borrower_name', 'book_id', 'condition', 'inspection_notes', 'returned_at'])
                ->with(['user:id,name', 'book:id,title,isbn'])
                ->where('status', Borrowing::STATUS_RETURNED)
                ->whereIn('condition', [Borrowing::CONDITION_DAMAGED, Borrowing::CONDITION_LOST])
                ->when($start, fn ($q) => $q->where('returned_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('returned_at', '<=', $end))
                ->latest('returned_at');

            return $this->mapReport($query, 'Damaged and Lost Books', [
                'ID', 'Borrower', 'Book', 'ISBN', 'Condition', 'Inspection Notes', 'Returned',
            ], fn (Borrowing $b) => [
                $b->id, $borrowerName($b), $bookTitle($b), $b->book?->isbn ?? '', $b->condition ?? '',
                $b->inspection_notes ?? '', $date($b->returned_at),
            ], $limit);
        }

        if ($type === 'charges') {
            $query = BookCharge::query()
                ->select([
                    'id', 'borrowing_id', 'user_id', 'book_id', 'charge_type', 'reason',
                    'amount', 'status', 'created_at', 'paid_at',
                ])
                ->with(['user:id,name', 'borrowing:id,borrower_name', 'book:id,title,isbn'])
                ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->latest('created_at');

            return $this->mapReport($query, 'Book Charges', [
                'ID', 'Borrower', 'Book', 'Charge Type', 'Description', 'Amount', 'Status', 'Recorded', 'Paid',
            ], fn (BookCharge $charge) => [
                $charge->id, $borrowerName($charge), $bookTitle($charge), $charge->charge_type,
                $charge->reason, (float) $charge->amount, $charge->status, $date($charge->created_at), $date($charge->paid_at),
            ], $limit);
        }

        if ($type === 'payments') {
            $bookPayments = BookChargePayment::query()
                ->select(['id', 'charge_id', 'user_id', 'amount', 'receipt_number', 'payment_reference', 'paid_at'])
                ->with([
                    'user:id,name',
                    'charge:id,book_id,borrowing_id,charge_type,reason',
                    'charge.book:id,title',
                    'charge.borrowing:id,borrower_name',
                ])
                ->when($start, fn ($q) => $q->where('paid_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('paid_at', '<=', $end))
                ->latest('paid_at')
                ->when($limit !== null, fn ($q) => $q->limit($limit))
                ->get()
                ->map(fn (BookChargePayment $payment) => [
                    $payment->receipt_number,
                    $payment->user?->name ?? $payment->charge?->borrowing?->borrower_name ?? 'Deleted borrower',
                    $payment->charge?->book?->title ?? 'Deleted book',
                    ucfirst($payment->charge?->charge_type ?? 'book charge'),
                    $payment->charge?->reason ?? '',
                    (float) $payment->amount,
                    $payment->payment_reference ?? '',
                    $date($payment->paid_at),
                ]);

            $finePayments = Fine::query()
                ->select(['id', 'user_id', 'borrowing_id', 'amount', 'paid_at'])
                ->with(['user:id,name', 'borrowing:id,book_id,borrower_name', 'borrowing.book:id,title'])
                ->where('status', Fine::STATUS_PAID)
                ->when($start, fn ($q) => $q->where('paid_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('paid_at', '<=', $end))
                ->latest('paid_at')
                ->when($limit !== null, fn ($q) => $q->limit($limit))
                ->get()
                ->map(fn (Fine $fine) => [
                    'Fine-'.$fine->id,
                    $fine->user?->name ?? $fine->borrowing?->borrower_name ?? 'Deleted borrower',
                    $fine->borrowing?->book?->title ?? 'Deleted book',
                    'Overdue fine',
                    '',
                    (float) $fine->amount,
                    '',
                    $date($fine->paid_at),
                ]);

            return [
                'title' => 'Payment Transactions',
                'headers' => ['Receipt / ID', 'Borrower', 'Book', 'Payment Type', 'Description', 'Amount', 'Reference', 'Paid Date'],
                'rows' => $bookPayments->concat($finePayments)->sortByDesc(fn ($row) => $row[7])->take($limit)->values()->all(),
            ];
        }

        if ($type === 'outstanding') {
            $chargeRows = BookCharge::query()
                ->select([
                    'id', 'borrowing_id', 'user_id', 'book_id', 'charge_type', 'reason', 'amount', 'created_at',
                ])
                ->with(['user:id,name', 'borrowing:id,borrower_name', 'book:id,title,isbn'])
                ->where('status', BookCharge::STATUS_UNPAID)
                ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->latest('created_at')
                ->when($limit !== null, fn ($q) => $q->limit($limit))
                ->get()
                ->map(fn (BookCharge $charge) => [
                    $charge->id, $borrowerName($charge), $bookTitle($charge), ucfirst($charge->charge_type),
                    $charge->reason, (float) $charge->amount, $date($charge->created_at),
                ]);

            $fineRows = Fine::query()
                ->select(['id', 'user_id', 'borrowing_id', 'amount', 'overdue_days', 'created_at'])
                ->with(['user:id,name', 'borrowing:id,book_id,borrower_name', 'borrowing.book:id,title'])
                ->where('status', Fine::STATUS_UNPAID)
                ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
                ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
                ->latest('created_at')
                ->when($limit !== null, fn ($q) => $q->limit($limit))
                ->get()
                ->map(fn (Fine $fine) => [
                    $fine->id, $fine->user?->name ?? $fine->borrowing?->borrower_name ?? 'Deleted borrower',
                    $fine->borrowing?->book?->title ?? 'Deleted book', 'Overdue fine',
                    "{$fine->overdue_days} overdue days", (float) $fine->amount, $date($fine->created_at),
                ]);

            return [
                'title' => 'Outstanding Charges',
                'headers' => ['ID', 'Borrower', 'Book', 'Type', 'Description', 'Amount', 'Recorded'],
                'rows' => $chargeRows->concat($fineRows)->take($limit)->values()->all(),
            ];
        }

        throw new RuntimeException('Unsupported report type.');
    }

    private function mapReport(Builder $query, string $title, array $headers, callable $mapper, ?int $limit = null): array
    {
        return [
            'title' => $title,
            'headers' => $headers,
            'rows' => $query
                ->when($limit !== null, fn ($q) => $q->limit($limit))
                ->get()
                ->map($mapper)
                ->values()
                ->all(),
        ];
    }

    private function downloadCsv(array $report, string $filename)
    {
        return response()->streamDownload(function () use ($report) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['ShelfFlow', $report['title']], ',', '"', '');
            fputcsv($stream, ['Generated at', $report['generatedAt']], ',', '"', '');
            fputcsv($stream, ['Date range', $report['dateRange']], ',', '"', '');
            fputcsv($stream, ['Records', $report['recordCount']], ',', '"', '');
            fputcsv($stream, ['Total amount', number_format($report['totalAmount'], 2, '.', '')], ',', '"', '');
            fputcsv($stream, [], ',', '"', '');
            fputcsv($stream, $report['headers'], ',', '"', '');

            foreach ($report['rows'] as $row) {
                $safeRow = array_map(function ($value) {
                    if (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
                        return "'".$value;
                    }

                    return $value;
                }, $row);
                fputcsv($stream, $safeRow, ',', '"', '');
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function downloadXlsx(array $report, string $filename)
    {
        $worksheetPath = tempnam(sys_get_temp_dir(), 'shelfflow-sheet-');
        $archivePath = tempnam(sys_get_temp_dir(), 'shelfflow-xlsx-');

        if ($worksheetPath === false || $archivePath === false) {
            throw new RuntimeException('The report export could not allocate temporary storage.');
        }

        $stream = null;
        try {
            $stream = fopen($worksheetPath, 'wb');
            if ($stream === false) {
                throw new RuntimeException('The report worksheet could not be written.');
            }

            fwrite($stream, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>');
            fwrite($stream, '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>');
            $this->writeXlsxRow($stream, 1, [$report['title']], [1]);
            $this->writeXlsxRow($stream, 2, ['Generated at', $report['generatedAt']]);
            $this->writeXlsxRow($stream, 3, ['Date range', $report['dateRange']]);
            $this->writeXlsxRow($stream, 4, ['Records', $report['recordCount'], 'Total amount', $report['totalAmount']]);
            $this->writeXlsxRow($stream, 5, $report['headers'], [], true);

            $amountColumns = [];
            foreach ($report['headers'] as $index => $header) {
                if (str_contains(strtolower($header), 'amount')) {
                    $amountColumns[] = $index;
                }
            }

            $rowNumber = 6;
            foreach ($report['rows'] as $row) {
                $this->writeXlsxRow($stream, $rowNumber++, $row, $amountColumns);
            }
            fwrite($stream, '</sheetData></worksheet>');
            fclose($stream);
            $stream = null;

            $zip = new ZipArchive;
            if ($zip->open($archivePath, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('The XLSX report archive could not be created.');
            }

            $files = [
                '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                    .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                    .'<Default Extension="xml" ContentType="application/xml"/>'
                    .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                    .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                    .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                    .'</Types>',
                '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                    .'</Relationships>',
                'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                    .'<sheets><sheet name="'.htmlspecialchars($report['title'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'" sheetId="1" r:id="rId1"/></sheets></workbook>',
                'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                    .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                    .'</Relationships>',
                'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                    .'<numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;₱&quot;#,##0.00"/></numFmts>'
                    .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="16"/><name val="Calibri"/></font></fonts>'
                    .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
                    .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                    .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                    .'<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                    .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/>'
                    .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs>'
                    .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
            ];

            foreach ($files as $name => $contents) {
                if (! $zip->addFromString($name, $contents)) {
                    throw new RuntimeException('The XLSX report metadata could not be written.');
                }
            }
            if (! $zip->addFile($worksheetPath, 'xl/worksheets/sheet1.xml') || ! $zip->close()) {
                throw new RuntimeException('The XLSX report worksheet could not be packaged.');
            }
        } catch (Throwable $exception) {
            if (is_resource($stream)) {
                fclose($stream);
            }
            if (file_exists($worksheetPath)) {
                unlink($worksheetPath);
            }
            if (file_exists($archivePath)) {
                unlink($archivePath);
            }

            throw $exception;
        }

        unlink($worksheetPath);

        return response()->download(
            $archivePath,
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    private function writeXlsxRow($stream, int $rowNumber, array $values, array $amountColumns = [], bool $header = false): void
    {
        fwrite($stream, '<row r="'.$rowNumber.'">');
        foreach (array_values($values) as $index => $value) {
            $reference = $this->columnName($index + 1).$rowNumber;
            $style = $header ? ' s="1"' : (in_array($index, $amountColumns, true) && is_numeric($value) ? ' s="2"' : '');
            if (is_int($value) || is_float($value)) {
                fwrite($stream, '<c r="'.$reference.'"'.$style.'><v>'.$value.'</v></c>');
            } else {
                $escaped = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                fwrite($stream, '<c r="'.$reference.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.$escaped.'</t></is></c>');
            }
        }
        fwrite($stream, '</row>');
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)).$name;
            $number = intdiv($number, 26);
        }

        return $name;
    }

    private function dateRangeLabel(?Carbon $start, ?Carbon $end): string
    {
        if (! $start && ! $end) {
            return 'All dates';
        }

        return ($start?->format('M d, Y') ?? 'Beginning')
            .' – '
            .($end?->format('M d, Y') ?? 'Present');
    }
}
