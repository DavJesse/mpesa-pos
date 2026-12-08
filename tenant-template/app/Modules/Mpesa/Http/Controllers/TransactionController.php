<?php

namespace App\Modules\Mpesa\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Mpesa\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    /**
     * List transactions with BranchScope enforcement, eager-loaded relations, and filters.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'success', 'failed'])],
            'branch_id' => ['nullable', 'uuid'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $this->buildFilteredQuery($request);
        $perPage = (int) $request->input('per_page', 20);

        $summaryRow = (clone $query)
            ->reorder()
            ->setEagerLoads([])
            ->selectRaw("
                COALESCE(SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END), 0) as total_collected,
                COALESCE(SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END), 0) as confirmed_count,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as pending_count,
                COALESCE(SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END), 0) as failed_count
            ")
            ->first();

        $paginated = $query->paginate($perPage);

        return response()->json(array_merge($paginated->toArray(), [
            'summary' => [
                'total_collected' => (float) ($summaryRow->total_collected ?? 0),
                'confirmed_count' => (int) ($summaryRow->confirmed_count ?? 0),
                'pending_count' => (int) ($summaryRow->pending_count ?? 0),
                'failed_count' => (int) ($summaryRow->failed_count ?? 0),
            ],
        ]));
    }

    /**
     * Stream filtered transactions as a UTF-8 BOM CSV file (Admin only).
     */
    public function export(Request $request): StreamedResponse
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'success', 'failed'])],
            'branch_id' => ['nullable', 'uuid'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $query = $this->buildFilteredQuery($request);
        $filename = 'mpesa-transactions-' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Excel opens special characters and formatting cleanly
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Transaction ID',
                'Created At',
                'Paid At',
                'Branch',
                'Teller',
                'Customer Name',
                'Customer Phone',
                'Amount (KES)',
                'Status',
                'M-Pesa Receipt',
                'Result Code',
                'Result Description',
            ]);

            $query->chunk(500, function ($transactions) use ($handle) {
                foreach ($transactions as $tx) {
                    fputcsv($handle, [
                        $tx->id,
                        optional($tx->created_at)->toDateTimeString(),
                        optional($tx->paid_at)->toDateTimeString(),
                        optional($tx->branch)->name ?? '',
                        optional($tx->user)->name ?? '',
                        optional($tx->contact)->name ?? '',
                        optional($tx->contact)->phone_number ?? '',
                        number_format((float) $tx->amount, 2, '.', ''),
                        strtoupper($tx->status),
                        $tx->mpesa_receipt_number ?? '',
                        $tx->mpesa_result_code ?? '',
                        $tx->mpesa_result_desc ?? '',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Build a filtered Transaction query shared by both index() and export().
     * BranchScope on Transaction automatically restricts non-admin users to their branch.
     */
    private function buildFilteredQuery(Request $request): Builder
    {
        $query = Transaction::with([
            'contact:id,name,phone_number',
            'branch:id,name',
            'user:id,name',
        ])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Only admins can filter across arbitrary branches; non-admins are already scoped by BranchScope.
        if ($request->filled('branch_id') && $request->user()?->isAdmin()) {
            $query->where('branch_id', $request->input('branch_id'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->input('to'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $normalizedSearch = $this->normalizeSearchDigits($search);

            $query->where(function (Builder $q) use ($search, $normalizedSearch) {
                $q->where('mpesa_receipt_number', 'like', "%{$search}%")
                    ->orWhere('mpesa_checkout_request_id', 'like', "%{$search}%")
                    ->orWhereHas('contact', function (Builder $cq) use ($search, $normalizedSearch) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone_number', 'like', "%{$search}%");

                        if ($normalizedSearch !== '' && $normalizedSearch !== $search) {
                            $cq->orWhere('phone_number', 'like', "%{$normalizedSearch}%");
                        }
                    });
            });
        }

        return $query;
    }

    /**
     * Convert partial or local Kenyan phone queries (e.g. 0712 345, +254712) into 254... digits.
     */
    private function normalizeSearchDigits(string $search): string
    {
        $digits = preg_replace('/\D+/', '', $search);
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '07') || str_starts_with($digits, '01')) {
            return '254' . substr($digits, 1);
        }

        if ((str_starts_with($digits, '7') || str_starts_with($digits, '1')) && strlen($digits) <= 9) {
            return '254' . $digits;
        }

        return $digits;
    }
}
