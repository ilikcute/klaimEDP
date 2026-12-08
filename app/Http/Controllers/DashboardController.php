<?php

namespace App\Http\Controllers;

use App\Enums\ClaimState;
use App\Models\BbmStandard;
use App\Models\Claim;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(protected ReportService $reportService) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $kpi = $this->reportService->getDashboardKPI($user);

        // Recent claims
        $recentClaims = Claim::with(['requester', 'bbmDetail', 'payment'])
            ->forUser($user)
            ->latest('id')
            ->limit(5)
            ->get();

        // Pending tasks (requires action by current user)
        $tasksQuery = Claim::with(['requester', 'bbmDetail', 'slaInstances'])
            ->latest('id');

        $userRoles = $user->roles->pluck('name')->toArray();

        if ($user->hasRole('ADMIN')) {
            $tasksQuery->whereNotIn('current_state', [ClaimState::PAID, ClaimState::REJECTED, ClaimState::CANCELLED]);
        } else {
            $tasksQuery->where(function ($q) use ($user, $userRoles) {
                $q->where(function ($rev) use ($user) {
                    $rev->where('requester_id', $user->id)
                        ->where('current_state', ClaimState::NEED_REVISION);
                });

                $actionStates = [];
                if (in_array('EDP_ADM', $userRoles)) {
                    array_push($actionStates, ClaimState::SUBMITTED, ClaimState::EDP_REVIEW);
                }
                if (in_array('EDP_SUPERVISOR', $userRoles)) {
                    $actionStates[] = ClaimState::SUPERVISOR_VERIFICATION;
                }
                if (in_array('EDP_MANAGER', $userRoles)) {
                    $actionStates[] = ClaimState::MANAGER_VERIFICATION;
                }
                if (in_array('FINANCE', $userRoles)) {
                    array_push($actionStates, ClaimState::FINANCE_VERIFICATION, ClaimState::APPROVED, ClaimState::PAYMENT_PROCESS);
                }
                if (in_array('DBM', $userRoles) || in_array('BM', $userRoles)) {
                    $actionStates[] = ClaimState::MANAGEMENT_APPROVAL;
                }

                if (!empty($actionStates)) {
                    $q->orWhere(function ($act) use ($user, $actionStates) {
                        $act->where('requester_id', '!=', $user->id)
                            ->whereIn('current_state', $actionStates);
                    });
                }
            });
        }

        $pendingTasks = $tasksQuery->limit(10)->get();

        $bbmStandards = BbmStandard::where('is_active', true)
            ->latest('effective_from')
            ->get(['vehicle_type', 'standard_km_per_liter'])
            ->unique(fn ($s) => $s->vehicle_type instanceof \BackedEnum ? $s->vehicle_type->value : (string) $s->vehicle_type)
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'kpi' => $kpi,
                'recent_claims' => $recentClaims,
                'pending_tasks' => $pendingTasks,
                'bbm_standards' => $bbmStandards,
            ],
        ]);
    }
}
