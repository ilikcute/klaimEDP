<?php

namespace App\Services;

use App\Enums\ClaimState;
use App\Enums\ClaimType;
use App\Models\Claim;
use App\Models\ClaimHealthDetail;
use App\Models\HealthPolicy;
use Symfony\Component\HttpKernel\Exception\HttpException;

class HealthService
{
    public function getUtilizationSummary(int $userId, ?int $year = null): array
    {
        $year = $year ?: (int)date('Y');
        $policy = HealthPolicy::getActivePolicy("{$year}-01-01")
            ?? HealthPolicy::where('is_active', true)->latest('effective_from')->first();
        $limit = $policy ? (float)$policy->annual_limit : 10000000.00;

        $claims = Claim::where('requester_id', $userId)
            ->where('claim_type', ClaimType::HEALTH)
            ->whereYear('claim_date', $year)
            ->whereNotIn('current_state', [ClaimState::REJECTED, ClaimState::CANCELLED])
            ->get();

        $paid = 0.0;
        $approved = 0.0;
        $pending = 0.0;

        foreach ($claims as $claim) {
            $amount = (float)$claim->total_amount;
            if ($claim->current_state === ClaimState::PAID) {
                $paid += $amount;
            } elseif ($claim->current_state === ClaimState::APPROVED || $claim->current_state === ClaimState::PAYMENT_PROCESS) {
                $approved += $amount;
            } else {
                $pending += $amount;
            }
        }

        $used = $paid + $approved;
        $remaining = max(0.0, $limit - $used);
        $utilizationPercent = $limit > 0 ? round(($used / $limit) * 100, 2) : 0;

        return [
            'year' => $year,
            'limit' => $limit,
            'paid' => $paid,
            'approved' => $approved,
            'pending' => $pending,
            'remaining' => $remaining,
            'utilization_percent' => $utilizationPercent,
        ];
    }

    public function assertWithinAnnualLimit(Claim $claim): void
    {
        if ($claim->claim_type !== ClaimType::HEALTH) {
            return;
        }

        $year = (int)($claim->claim_date ? $claim->claim_date->format('Y') : date('Y'));
        $policy = HealthPolicy::getActivePolicy("{$year}-01-01")
            ?? HealthPolicy::where('is_active', true)->latest('effective_from')->first();
        $limit = $policy ? (float)$policy->annual_limit : 10000000.00;

        // Lock requester's active health claims for this year to prevent concurrent cap bypass
        $committedAmount = (float) Claim::where('requester_id', $claim->requester_id)
            ->where('claim_type', ClaimType::HEALTH)
            ->whereYear('claim_date', $year)
            ->where('id', '!=', $claim->id)
            ->whereNotIn('current_state', [ClaimState::DRAFT, ClaimState::REJECTED, ClaimState::CANCELLED])
            ->lockForUpdate()
            ->sum('total_amount');

        if (($committedAmount + (float)$claim->total_amount) > $limit) {
            $remaining = max(0.0, $limit - $committedAmount);
            throw new HttpException(422, 'Total klaim kesehatan melebihi sisa plafon tahunan (sisa plafon: Rp ' . number_format($remaining, 0, ',', '.') . ').');
        }
    }

    public function attachHealthDetail(Claim $claim, ?int $year = null): ClaimHealthDetail
    {
        $claimYear = $year ?: (int)($claim->claim_date ? $claim->claim_date->format('Y') : date('Y'));
        $policy = HealthPolicy::getActivePolicy("{$claimYear}-01-01")
            ?? HealthPolicy::where('is_active', true)->latest('effective_from')->first()
            ?? HealthPolicy::firstOrCreate(
                ['name' => "Kebijakan Klaim Kesehatan Tahunan {$claimYear}"],
                [
                    'annual_limit' => 10000000.00,
                    'effective_from' => "{$claimYear}-01-01",
                    'is_active' => true,
                ]
            );

        $limit = $policy->annual_limit;

        return ClaimHealthDetail::updateOrCreate(
            ['claim_id' => $claim->id],
            [
                'health_policy_id' => $policy->id,
                'policy_limit_snapshot' => $limit,
                'claim_year' => $claimYear,
            ]
        );
    }
}
