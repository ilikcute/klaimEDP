<?php

namespace App\Services;

use App\Enums\ClaimState;
use App\Enums\ClaimType;
use App\Enums\SlaStatus;
use App\Models\Claim;
use App\Models\ClaimBbmDetail;
use App\Models\ClaimReceipt;
use App\Models\HealthPolicy;
use App\Models\Payment;
use App\Models\SlaInstance;
use App\Models\User;
use App\Models\WorkflowAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function __construct(protected FraudDetectionService $fraudDetectionService) {}

    public function getDashboardKPI(User $user): array
    {
        $query = Claim::query()->forUser($user);

        $totalClaims = (clone $query)->count();
        $totalAmount = (float)(clone $query)->sum('total_amount');

        $paidAmount = (float)Payment::where('status', 'PAID')
            ->whereHas('claim', fn ($c) => $c->forUser($user))
            ->sum('amount');

        $pendingClaims = (clone $query)->whereNotIn('current_state', [
            ClaimState::PAID, ClaimState::REJECTED, ClaimState::CANCELLED, ClaimState::DRAFT
        ])->count();

        $pendingApproval = (clone $query)->where('current_state', ClaimState::MANAGEMENT_APPROVAL)->count();
        $pendingVerification = (clone $query)->whereIn('current_state', [
            ClaimState::SUPERVISOR_VERIFICATION, ClaimState::MANAGER_VERIFICATION, ClaimState::FINANCE_VERIFICATION
        ])->count();

        $now = now();
        $slaBaseQuery = SlaInstance::whereHas('claim', fn ($q) => $q->forUser($user));
        $openSla = (clone $slaBaseQuery)->whereNull('completed_at')->get(['started_at', 'due_at']);
        $openBreached = $openSla->filter(fn ($s) => $now->isAfter($s->due_at))->count();
        $slaAtRisk = $openSla->filter(function ($s) use ($now) {
            if ($now->isAfter($s->due_at)) {
                return false;
            }
            $totalMinutes = $s->started_at->diffInMinutes($s->due_at);
            $remainingMinutes = $now->diffInMinutes($s->due_at);

            return $totalMinutes > 0 && ($remainingMinutes / $totalMinutes) <= 0.25;
        })->count();

        $slaBreached = (clone $slaBaseQuery)
            ->whereNotNull('completed_at')
            ->where('status', SlaStatus::BREACHED)
            ->count() + $openBreached;

        // Calculate average processing days for paid claims visible to the user
        $paidClaims = Claim::query()
            ->forUser($user)
            ->where('current_state', ClaimState::PAID)
            ->whereNotNull('submitted_at')
            ->whereNotNull('paid_at')
            ->get(['submitted_at', 'paid_at']);

        $avgDays = 0;
        if ($paidClaims->count() > 0) {
            $totalDays = $paidClaims->reduce(function ($carry, $item) {
                return $carry + abs($item->submitted_at->diffInDays($item->paid_at));
            }, 0);
            $avgDays = round($totalDays / $paidClaims->count(), 1);
        }

        // Single grouped query for category distribution chart
        $typeRows = (clone $query)
            ->whereNotIn('current_state', [ClaimState::REJECTED, ClaimState::CANCELLED])
            ->selectRaw('claim_type, COUNT(*) as claim_count, COALESCE(SUM(total_amount), 0) as total_amount')
            ->groupBy('claim_type')
            ->get()
            ->keyBy(fn ($row) => $row->claim_type instanceof ClaimType ? $row->claim_type->value : (string) $row->claim_type);

        $activeTotal = (float) $typeRows->sum('total_amount');
        $byType = [];
        foreach ([ClaimType::BBM, ClaimType::TOL, ClaimType::HEALTH] as $type) {
            $row = $typeRows->get($type->value);
            $sum = $row ? (float) $row->total_amount : 0.0;
            $count = $row ? (int) $row->claim_count : 0;
            $byType[] = [
                'type' => $type->value,
                'label' => $type->label(),
                'count' => $count,
                'total_amount' => $sum,
                'percentage' => $activeTotal > 0 ? round(($sum / $activeTotal) * 100, 1) : 0,
            ];
        }

        return [
            'total_claims' => $totalClaims,
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'realization_percent' => $totalAmount > 0 ? round(($paidAmount / $totalAmount) * 100, 1) : 0,
            'pending_claims' => $pendingClaims,
            'pending_approval' => $pendingApproval,
            'pending_verification' => $pendingVerification,
            'sla_at_risk' => $slaAtRisk,
            'sla_breached' => $slaBreached,
            'average_processing_days' => $avgDays,
            'by_type' => $byType,
        ];
    }

    public function getClaimSummaryReport(array $filters = []): array
    {
        $query = Claim::with(['requester', 'receipts', 'payment'])
            ->latest('claim_date');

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

        $perPage = min(max((int) ($filters['per_page'] ?? 25), 1), 100);
        $claims = $query->paginate($perPage);

        return [
            'data' => $claims->items(),
            'pagination' => [
                'current_page' => $claims->currentPage(),
                'last_page' => $claims->lastPage(),
                'per_page' => $claims->perPage(),
                'total' => $claims->total(),
            ]
        ];
    }

    public function getClaimByTypeReport(): array
    {
        $types = [ClaimType::BBM, ClaimType::TOL, ClaimType::HEALTH];
        $totalSystemAmount = (float)Claim::whereNotIn('current_state', [ClaimState::REJECTED, ClaimState::CANCELLED])->sum('total_amount');

        $result = [];
        foreach ($types as $type) {
            $claims = Claim::where('claim_type', $type->value)
                ->whereNotIn('current_state', [ClaimState::REJECTED, ClaimState::CANCELLED]);

            $count = $claims->count();
            $sum = (float)$claims->sum('total_amount');
            $avg = $count > 0 ? round($sum / $count, 2) : 0;
            $percentage = $totalSystemAmount > 0 ? round(($sum / $totalSystemAmount) * 100, 2) : 0;

            $result[] = [
                'type' => $type->value,
                'label' => $type->label(),
                'count' => $count,
                'total_amount' => $sum,
                'average_amount' => $avg,
                'percentage' => $percentage,
            ];
        }

        return $result;
    }

    public function getHistoricalTrendReport(int $months = 6): array
    {
        $months = max(1, min($months, 36));
        $trend = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $year = $date->year;
            $month = $date->month;
            $label = $date->translatedFormat('M Y');

            $claims = Claim::whereYear('claim_date', $year)
                ->whereMonth('claim_date', $month)
                ->whereNotIn('current_state', [ClaimState::REJECTED, ClaimState::CANCELLED]);

            $count = (clone $claims)->count();
            $claimedAmount = (float)(clone $claims)->sum('total_amount');
            
            $paidAmount = (float)Payment::whereYear('payment_date', $year)
                ->whereMonth('payment_date', $month)
                ->where('status', 'PAID')
                ->sum('amount');

            $avgClaim = $count > 0 ? round($claimedAmount / $count, 2) : 0;

            $trend[] = [
                'period' => $label,
                'year' => $year,
                'month' => $month,
                'claim_count' => $count,
                'claimed_amount' => $claimedAmount,
                'paid_amount' => $paidAmount,
                'average_claim' => $avgClaim,
            ];
        }

        return $trend;
    }

    public function getSlaReport(): array
    {
        $now = now();
        $allInstances = SlaInstance::get(['status', 'started_at', 'due_at', 'completed_at', 'duration_minutes']);
        $totalInstances = $allInstances->count();
        $onTime = 0;
        $atRisk = 0;
        $breached = 0;

        foreach ($allInstances as $inst) {
            $effectiveStatus = $inst->calculateStatus();
            if ($effectiveStatus === SlaStatus::BREACHED) {
                $breached++;
            } elseif ($effectiveStatus === SlaStatus::AT_RISK) {
                $atRisk++;
            } else {
                $onTime++;
            }
        }

        $durations = $allInstances->whereNotNull('duration_minutes')
            ->pluck('duration_minutes')
            ->sort()
            ->values()
            ->toArray();

        $avgMinutes = count($durations) > 0 ? array_sum($durations) / count($durations) : 0;
        $median = $this->calculatePercentile($durations, 50);
        $p90 = $this->calculatePercentile($durations, 90);

        // Stage breakdown (counts completed breaches, open overdue breaches, and live open queue)
        $stageBreakdown = DB::table('sla_instances')
            ->join('workflow_stages', 'sla_instances.workflow_stage_id', '=', 'workflow_stages.id')
            ->select(
                'workflow_stages.name as stage_name',
                'workflow_stages.code as stage_code',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN sla_instances.completed_at IS NULL THEN 1 ELSE 0 END) as open_count'),
                DB::raw('AVG(duration_minutes) as avg_duration'),
                DB::raw("SUM(CASE WHEN sla_instances.status = 'BREACHED' OR (sla_instances.completed_at IS NULL AND sla_instances.due_at < ?) THEN 1 ELSE 0 END) as breached_count")
            )
            ->addBinding($now, 'select')
            ->groupBy('workflow_stages.id', 'workflow_stages.name', 'workflow_stages.code')
            ->get()
            ->map(function ($row) {
                $total = (int) $row->total;
                $breached = (int) $row->breached_count;
                $row->open_count = (int) $row->open_count;
                $row->breached_count = $breached;
                $row->breach_rate = $total > 0 ? round(($breached / $total) * 100, 1) : 0.0;
                return $row;
            });

        $bottleneckStage = $stageBreakdown
            ->sortByDesc(fn ($s) => [$s->breached_count, $s->open_count, (float) ($s->avg_duration ?? 0)])
            ->first();

        return [
            'metrics' => [
                'total_tasks' => $totalInstances,
                'on_time_percent' => $totalInstances > 0 ? round(($onTime / $totalInstances) * 100, 1) : 0,
                'at_risk_percent' => $totalInstances > 0 ? round(($atRisk / $totalInstances) * 100, 1) : 0,
                'breached_percent' => $totalInstances > 0 ? round(($breached / $totalInstances) * 100, 1) : 0,
                'average_duration_hours' => round($avgMinutes / 60, 1),
                'median_duration_hours' => round($median / 60, 1),
                'p90_duration_hours' => round($p90 / 60, 1),
            ],
            'bottleneck_stage' => $bottleneckStage,
            'stage_breakdown' => $stageBreakdown->values(),
        ];
    }

    public function getManagementApprovalReport(): array
    {
        $dbmApprovals = WorkflowAction::where('from_state', ClaimState::MANAGEMENT_APPROVAL->value)
            ->where('action', 'APPROVE')
            ->where('actor_role', 'DBM')
            ->count();

        $bmApprovals = WorkflowAction::where('from_state', ClaimState::MANAGEMENT_APPROVAL->value)
            ->where('action', 'APPROVE')
            ->where('actor_role', 'BM')
            ->count();

        $dbmAmount = (float)Claim::whereHas('workflowActions', function ($q) {
            $q->where('from_state', ClaimState::MANAGEMENT_APPROVAL->value)
              ->where('action', 'APPROVE')
              ->where('actor_role', 'DBM');
        })->sum('total_amount');

        $bmAmount = (float)Claim::whereHas('workflowActions', function ($q) {
            $q->where('from_state', ClaimState::MANAGEMENT_APPROVAL->value)
              ->where('action', 'APPROVE')
              ->where('actor_role', 'BM');
        })->sum('total_amount');

        return [
            'dbm' => [
                'role' => 'DBM (Deputy Branch Manager)',
                'approved_count' => $dbmApprovals,
                'total_amount' => $dbmAmount,
            ],
            'bm' => [
                'role' => 'BM (Branch Manager)',
                'approved_count' => $bmApprovals,
                'total_amount' => $bmAmount,
            ],
            'rule' => 'ANY_OF (DBM OR BM)',
        ];
    }

    public function getBbmReport(): array
    {
        $bbmDetails = ClaimBbmDetail::with(['claim.requester', 'vehicle'])->get();

        $totalKm = $bbmDetails->sum('distance_km');
        $totalLiter = $bbmDetails->sum('fuel_liter');
        $avgKmLiter = $totalLiter > 0 ? round($totalKm / $totalLiter, 2) : 0;

        $compliantCount = $bbmDetails->filter(fn($b) => $b->compliance_status === 'COMPLIANT')->count();
        $belowCount = $bbmDetails->filter(fn($b) => $b->compliance_status !== 'COMPLIANT')->count();
        $total = $bbmDetails->count();

        return [
            'summary' => [
                'total_km' => round($totalKm, 2),
                'total_liter' => round($totalLiter, 2),
                'average_km_per_liter' => $avgKmLiter,
                'compliant_percent' => $total > 0 ? round(($compliantCount / $total) * 100, 1) : 0,
                'below_standard_percent' => $total > 0 ? round(($belowCount / $total) * 100, 1) : 0,
            ],
            'details' => $bbmDetails->map(fn($item) => [
                'claim_number' => $item->claim?->claim_number,
                'requester' => $item->claim?->requester?->name,
                'vehicle' => $item->vehicle?->name . ' (' . $item->vehicle?->plate_number . ')',
                'vehicle_type' => $item->vehicle_type->value,
                'distance_km' => $item->distance_km,
                'fuel_liter' => $item->fuel_liter,
                'actual_km_per_liter' => $item->actual_km_per_liter,
                'standard_km_per_liter' => $item->standard_km_per_liter,
                'variance_km_per_liter' => $item->variance_km_per_liter,
                'compliance_status' => $item->compliance_status,
            ]),
        ];
    }

    public function getHealthReport(?int $year = null): array
    {
        $year = $year ?: (int)date('Y');
        $policy = HealthPolicy::getActivePolicy("{$year}-01-01")
            ?? HealthPolicy::where('is_active', true)->latest('effective_from')->first();
        $limit = $policy ? (float)$policy->annual_limit : 10000000.00;

        $rows = Claim::query()
            ->join('users', 'claims.requester_id', '=', 'users.id')
            ->where('users.is_active', true)
            ->whereNull('users.deleted_at')
            ->where('claims.claim_type', ClaimType::HEALTH->value)
            ->whereYear('claims.claim_date', $year)
            ->whereNotIn('claims.current_state', [ClaimState::REJECTED->value, ClaimState::CANCELLED->value])
            ->groupBy('users.id', 'users.name', 'users.email')
            ->selectRaw(
                'users.id as user_id, users.name, users.email, ' .
                'SUM(CASE WHEN claims.current_state = ? THEN claims.total_amount ELSE 0 END) as paid, ' .
                'SUM(CASE WHEN claims.current_state IN (?, ?) THEN claims.total_amount ELSE 0 END) as approved, ' .
                'SUM(CASE WHEN claims.current_state NOT IN (?, ?, ?) THEN claims.total_amount ELSE 0 END) as pending',
                [
                    ClaimState::PAID->value,
                    ClaimState::APPROVED->value,
                    ClaimState::PAYMENT_PROCESS->value,
                    ClaimState::PAID->value,
                    ClaimState::APPROVED->value,
                    ClaimState::PAYMENT_PROCESS->value,
                ]
            )
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $paid = (float) $row->paid;
            $approved = (float) $row->approved;
            $pending = (float) $row->pending;
            if ($paid > 0 || $pending > 0 || $approved > 0) {
                $used = $paid + $approved;
                $remaining = max(0.0, $limit - $used);
                $utilizationPercent = $limit > 0 ? round(($used / $limit) * 100, 2) : 0;

                $results[] = [
                    'user_id' => (int) $row->user_id,
                    'name' => $row->name,
                    'email' => $row->email,
                    'annual_limit' => $limit,
                    'paid' => $paid,
                    'approved' => $approved,
                    'pending' => $pending,
                    'remaining' => $remaining,
                    'utilization_percent' => $utilizationPercent,
                ];
            }
        }

        return [
            'year' => $year,
            'annual_limit' => $limit,
            'users' => $results,
        ];
    }

    public function getAgingReport(): array
    {
        $openClaims = Claim::whereNotIn('current_state', [
            ClaimState::PAID, ClaimState::REJECTED, ClaimState::CANCELLED, ClaimState::DRAFT
        ])->get();

        $brackets = [
            '0_1_day' => 0,
            '2_3_days' => 0,
            '4_7_days' => 0,
            '8_14_days' => 0,
            'over_14_days' => 0,
        ];

        $now = now();
        foreach ($openClaims as $claim) {
            $days = $claim->submitted_at ? $claim->submitted_at->diffInDays($now) : $claim->created_at->diffInDays($now);
            if ($days <= 1) {
                $brackets['0_1_day']++;
            } elseif ($days <= 3) {
                $brackets['2_3_days']++;
            } elseif ($days <= 7) {
                $brackets['4_7_days']++;
            } elseif ($days <= 14) {
                $brackets['8_14_days']++;
            } else {
                $brackets['over_14_days']++;
            }
        }

        return [
            'brackets' => $brackets,
            'total_open' => $openClaims->count(),
        ];
    }

    public function getDuplicateDetectionReport(): array
    {
        // Detect receipts with identical amount and transaction_date across claims
        $duplicates = DB::table('claim_receipts as r1')
            ->join('claim_receipts as r2', function ($join) {
                $join->on('r1.amount', '=', 'r2.amount')
                    ->on('r1.transaction_date', '=', 'r2.transaction_date')
                    ->on('r1.id', '<', 'r2.id');
            })
            ->join('claims as c1', 'r1.claim_id', '=', 'c1.id')
            ->join('claims as c2', 'r2.claim_id', '=', 'c2.id')
            ->join('users as u1', 'c1.requester_id', '=', 'u1.id')
            ->select(
                'r1.amount',
                'r1.transaction_date',
                'r1.merchant',
                'c1.claim_number as claim1_number',
                'c2.claim_number as claim2_number',
                'u1.name as requester_name'
            )
            ->limit(50)
            ->get();

        $fraudReport = $this->fraudDetectionService->getSystemFraudReport();

        return [
            'potential_duplicates_count' => $duplicates->count(),
            'records' => $duplicates,
            'duplicate_documents' => $fraudReport['duplicate_documents'],
            'odometer_anomalies' => $fraudReport['odometer_anomalies'],
            'gps_mismatches' => $fraudReport['gps_mismatches'],
            'registered_spbu_count' => $fraudReport['registered_spbu_count'],
            'total_fraud_alerts' => $duplicates->count()
                + count($fraudReport['duplicate_documents'])
                + count($fraudReport['odometer_anomalies'])
                + count($fraudReport['gps_mismatches']),
        ];
    }

    public function getRegionalHeatmapReport(): array
    {
        $rows = Claim::query()
            ->join('users', 'claims.requester_id', '=', 'users.id')
            ->whereNotIn('claims.current_state', [ClaimState::REJECTED->value, ClaimState::CANCELLED->value])
            ->select(
                'users.wilayah',
                'claims.requester_id',
                'claims.total_amount',
                'claims.current_state'
            )
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            $raw = trim((string) ($row->wilayah ?? ''));
            $label = $raw !== '' ? ucwords(strtolower($raw)) : 'Tanpa Wilayah';
            $key = strtolower($label);

            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'wilayah' => $label,
                    'claim_count' => 0,
                    'total_amount' => 0.0,
                    'paid_amount' => 0.0,
                    'requesters' => [],
                ];
            }

            $grouped[$key]['claim_count']++;
            $grouped[$key]['total_amount'] += (float) $row->total_amount;
            $stateVal = $row->current_state instanceof ClaimState ? $row->current_state->value : (string) $row->current_state;
            if ($stateVal === ClaimState::PAID->value) {
                $grouped[$key]['paid_amount'] += (float) $row->total_amount;
            }
            $grouped[$key]['requesters'][$row->requester_id] = true;
        }

        $regions = array_values($grouped);
        usort($regions, fn ($a, $b) => $b['total_amount'] <=> $a['total_amount'] ?: $b['claim_count'] <=> $a['claim_count']);

        $maxAmount = !empty($regions) ? max(array_column($regions, 'total_amount')) : 0.0;
        $maxCount = !empty($regions) ? max(array_column($regions, 'claim_count')) : 0;
        $grandAmount = array_sum(array_column($regions, 'total_amount'));

        $formatted = array_map(function ($r) use ($maxAmount, $maxCount, $grandAmount) {
            $intensity = $maxAmount > 0
                ? (int) round(($r['total_amount'] / $maxAmount) * 100)
                : ($maxCount > 0 ? (int) round(($r['claim_count'] / $maxCount) * 100) : 0);

            return [
                'wilayah' => $r['wilayah'],
                'claim_count' => $r['claim_count'],
                'unique_requesters' => count($r['requesters']),
                'total_amount' => round($r['total_amount'], 2),
                'paid_amount' => round($r['paid_amount'], 2),
                'share_percent' => $grandAmount > 0 ? round(($r['total_amount'] / $grandAmount) * 100, 1) : 0.0,
                'intensity' => $intensity,
            ];
        }, $regions);

        return [
            'total_regions' => count($formatted),
            'top_region' => $formatted[0] ?? null,
            'regions' => $formatted,
        ];
    }

    public function getSpendingForecastReport(int $months = 6): array
    {
        $months = max(3, min($months, 12));
        $history = $this->getHistoricalTrendReport($months);
        $amounts = array_column($history, 'claimed_amount');
        $counts = array_column($history, 'claim_count');

        $predictedAmount = $this->forecastNextValue($amounts);
        $predictedCount = (int) round($this->forecastNextValue($counts));

        $activeMonths = array_values(array_filter($amounts, fn ($v) => $v > 0));
        $baseline = !empty($activeMonths) ? end($activeMonths) : 0.0;
        $deltaPercent = $baseline > 0 ? round((($predictedAmount - $baseline) / $baseline) * 100, 1) : 0.0;

        $trendDirection = 'STABLE';
        if ($deltaPercent >= 5.0) {
            $trendDirection = 'UP';
        } elseif ($deltaPercent <= -5.0) {
            $trendDirection = 'DOWN';
        }

        // Category projection based on current active distribution
        $byType = $this->getClaimByTypeReport();
        $categoryForecast = array_map(fn ($item) => [
            'type' => $item['type'],
            'label' => $item['label'],
            'share_percent' => $item['percentage'],
            'predicted_amount' => round($predictedAmount * ($item['percentage'] / 100), 2),
        ], $byType);

        return [
            'next_period' => Carbon::now()->addMonth()->translatedFormat('M Y'),
            'predicted_amount' => round($predictedAmount, 2),
            'predicted_claim_count' => max(0, $predictedCount),
            'baseline_amount' => round((float) $baseline, 2),
            'delta_percent' => $deltaPercent,
            'trend_direction' => $trendDirection,
            'active_months_count' => count($activeMonths),
            'method' => 'Blended OLS Linear Regression + 3-Month Moving Average',
            'history' => $history,
            'by_category' => $categoryForecast,
        ];
    }

    public function getPredictiveAnalyticsReport(int $months = 6): array
    {
        return [
            'heatmap' => $this->getRegionalHeatmapReport(),
            'forecast' => $this->getSpendingForecastReport($months),
            'sla' => $this->getSlaReport(),
        ];
    }

    protected function forecastNextValue(array $series): float
    {
        $n = count($series);
        if ($n === 0) {
            return 0.0;
        }

        // OLS linear trend across time indices 0..n-1
        $sumX = 0.0;
        $sumY = 0.0;
        $sumXY = 0.0;
        $sumX2 = 0.0;
        foreach ($series as $i => $val) {
            $y = (float) $val;
            $sumX += $i;
            $sumY += $y;
            $sumXY += $i * $y;
            $sumX2 += $i * $i;
        }

        $denom = ($n * $sumX2) - ($sumX * $sumX);
        $slope = $denom != 0.0 ? (($n * $sumXY) - ($sumX * $sumY)) / $denom : 0.0;
        $intercept = ($sumY - ($slope * $sumX)) / $n;
        $linearNext = max(0.0, $intercept + ($slope * $n));

        $recent = array_slice($series, -min(3, $n));
        $recentAvg = count($recent) > 0 ? array_sum($recent) / count($recent) : 0.0;

        // Dampen noisy spikes by blending 60% linear trend + 40% recent 3-month average
        return max(0.0, (0.6 * $linearNext) + (0.4 * $recentAvg));
    }

    protected function calculatePercentile(array $data, int $percentile): float
    {
        if (empty($data)) return 0.0;
        sort($data);
        $index = ($percentile / 100) * (count($data) - 1);
        $fraction = $index - floor($index);
        $lower = $data[(int)floor($index)];
        $upper = $data[(int)ceil($index)];

        return $lower + ($upper - $lower) * $fraction;
    }
}
