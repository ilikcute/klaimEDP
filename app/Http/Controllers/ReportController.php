<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Services\AuditService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService,
        protected AuditService $auditService
    ) {}

    protected function authorizeReport(Request $request, string $permission = 'report.view'): void
    {
        $user = $request->user();
        if (!$user || (!$user->hasPermission($permission) && !$user->hasPermission('page.reports'))) {
            abort(403, 'Unauthorized.');
        }
    }

    public function claims(Request $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'success' => true,
            'data' => $this->reportService->getClaimSummaryReport($request->all()),
        ]);
    }

    public function byType(Request $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'success' => true,
            'data' => $this->reportService->getClaimByTypeReport(),
        ]);
    }

    public function historical(Request $request): JsonResponse
    {
        $this->authorizeReport($request);
        $months = max(1, min((int) ($request->months ?? 6), 36));

        return response()->json([
            'success' => true,
            'data' => $this->reportService->getHistoricalTrendReport($months),
        ]);
    }

    public function sla(Request $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'success' => true,
            'data' => $this->reportService->getSlaReport(),
        ]);
    }

    public function bbm(Request $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'success' => true,
            'data' => $this->reportService->getBbmReport(),
        ]);
    }

    public function health(Request $request): JsonResponse
    {
        $this->authorizeReport($request);
        $year = $request->filled('year') ? (int) $request->year : null;

        return response()->json([
            'success' => true,
            'data' => $this->reportService->getHealthReport($year),
        ]);
    }

    public function aging(Request $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'success' => true,
            'data' => $this->reportService->getAgingReport(),
        ]);
    }

    public function managementApproval(Request $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'success' => true,
            'data' => $this->reportService->getManagementApprovalReport(),
        ]);
    }

    public function duplicates(Request $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'success' => true,
            'data' => $this->reportService->getDuplicateDetectionReport(),
        ]);
    }

    public function analytics(Request $request): JsonResponse
    {
        $this->authorizeReport($request);
        $months = max(3, min((int) ($request->months ?? 6), 12));

        return response()->json([
            'success' => true,
            'data' => $this->reportService->getPredictiveAnalyticsReport($months),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        if (!$user || !$user->hasPermission('report.export')) {
            abort(403, 'Unauthorized.');
        }

        $filters = $request->only(['claim_type', 'status', 'date_from', 'date_to', 'requester_id']);
        $this->auditService->log($user, 'REPORT_EXPORTED', Claim::class, 0, null, [
            'format' => 'CSV',
            'filters' => $filters,
        ]);

        $query = Claim::with(['requester', 'payment'])->latest('claim_date');
        if (!empty($filters['claim_type'])) {
            $query->where('claim_type', $filters['claim_type']);
        }
        if (!empty($filters['status'])) {
            $query->where('current_state', $filters['status']);
        }
        if (!empty($filters['date_from'])) {
            $query->whereDate('claim_date', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('claim_date', '<=', $filters['date_to']);
        }
        if (!empty($filters['requester_id'])) {
            $query->where('requester_id', $filters['requester_id']);
        }

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="rekap_klaim_' . date('Ymd_His') . '.csv"',
            'X-Content-Type-Options' => 'nosniff',
        ];

        $sanitizeCsv = static function ($value): string {
            $str = (string) ($value ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $str;
            }

            return $str;
        };

        return response()->stream(function () use ($query, $sanitizeCsv) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Nomor Klaim',
                'Requester',
                'Jenis Klaim',
                'Tanggal Klaim',
                'Total Nominal (IDR)',
                'Status Saat Ini',
                'Tanggal Diajukan',
                'Tanggal Disetujui',
                'Tanggal Dibayar',
                'Keterangan',
            ]);

            foreach ($query->cursor() as $claim) {
                fputcsv($handle, [
                    $sanitizeCsv($claim->claim_number),
                    $sanitizeCsv($claim->requester?->name),
                    $claim->claim_type->value,
                    $claim->claim_date?->format('Y-m-d'),
                    $claim->total_amount,
                    $claim->current_state->value,
                    $claim->submitted_at?->format('Y-m-d H:i:s'),
                    $claim->approved_at?->format('Y-m-d H:i:s'),
                    $claim->paid_at?->format('Y-m-d H:i:s'),
                    $sanitizeCsv($claim->description),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
