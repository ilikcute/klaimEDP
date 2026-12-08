<?php

namespace App\Services;

use App\Enums\ClaimState;
use App\Enums\ClaimType;
use App\Models\Claim;
use App\Models\ClaimBbmDetail;
use App\Models\ClaimDocument;
use App\Models\ClaimReceipt;
use App\Models\SpbuLocation;
use Illuminate\Support\Collection;

class FraudDetectionService
{
    private const MAX_SINGLE_CLAIM_DISTANCE_KM = 800.0;

    public function analyzeClaim(Claim $claim): array
    {
        $claim->loadMissing(['documents', 'receipts', 'bbmDetail.vehicle']);

        $alerts = [];
        $gpsChecks = [];
        $activeSpbus = SpbuLocation::where('is_active', true)->get();

        // 1. Duplicate uploaded receipt photos (matches either raw pre-watermark hash or stored file hash)
        foreach ($claim->documents as $doc) {
            $matches = $this->findDuplicateDocumentMatches(
                $doc->checksum_sha256,
                $doc->original_checksum_sha256,
                $claim->id
            );

            if (!empty($matches)) {
                $claimNumbers = collect($matches)->pluck('claim_number')->unique()->values()->all();
                $alerts[] = [
                    'code' => 'DUPLICATE_DOCUMENT_HASH',
                    'severity' => 'HIGH',
                    'title' => 'Foto Kuitansi Duplikat Terdeteksi',
                    'detail' => "Lampiran \"{$doc->original_filename}\" identik dengan dokumen pada klaim: " . implode(', ', $claimNumbers) . '.',
                    'meta' => [
                        'document_id' => $doc->id,
                        'matched_claims' => $matches,
                    ],
                ];
            }
        }

        // 2. Duplicate receipt entries (same amount & transaction_date on another active claim)
        foreach ($claim->receipts as $receipt) {
            $dupReceipts = ClaimReceipt::query()
                ->where('claim_id', '!=', $claim->id)
                ->where('amount', $receipt->amount)
                ->whereDate('transaction_date', $receipt->transaction_date)
                ->whereHas('claim', fn ($q) => $q->whereNotIn('current_state', [ClaimState::REJECTED, ClaimState::CANCELLED]))
                ->with('claim:id,claim_number')
                ->limit(5)
                ->get();

            if ($dupReceipts->isNotEmpty()) {
                $claimNumbers = $dupReceipts->pluck('claim.claim_number')->filter()->unique()->values()->all();
                $alerts[] = [
                    'code' => 'DUPLICATE_RECEIPT',
                    'severity' => 'MEDIUM',
                    'title' => 'Potensi Nota Ganda (Nominal & Tanggal Sama)',
                    'detail' => sprintf(
                        'Nota %s senilai Rp %s (%s) cocok dengan klaim: %s.',
                        $receipt->merchant ?: 'tanpa nama',
                        number_format((float) $receipt->amount, 0, ',', '.'),
                        $receipt->transaction_date?->format('Y-m-d'),
                        implode(', ', $claimNumbers)
                    ),
                    'meta' => [
                        'receipt_id' => $receipt->id,
                        'matched_claim_numbers' => $claimNumbers,
                    ],
                ];
            }
        }

        // 3. Odometer & BBM efficiency anomaly detection
        if ($claim->claim_type === ClaimType::BBM && $claim->bbmDetail) {
            $alerts = array_merge($alerts, $this->evaluateBbmAnomalies($claim->bbmDetail));
        }

        // 4. GPS cross-check against registered SPBU locations (BBM claims)
        if ($claim->claim_type === ClaimType::BBM) {
            foreach ($claim->documents as $doc) {
                $isImage = str_starts_with((string) $doc->mime_type, 'image/');
                if ($doc->latitude !== null && $doc->longitude !== null) {
                    $check = $this->checkGpsAgainstSpbu((float) $doc->latitude, (float) $doc->longitude, $activeSpbus);
                    $check['document_id'] = $doc->id;
                    $check['filename'] = $doc->original_filename;
                    $gpsChecks[] = $check;

                    if ($check['spbu_available'] && !$check['within_radius']) {
                        $distText = $check['distance_meters'] >= 1000
                            ? round($check['distance_meters'] / 1000, 2) . ' km'
                            : round($check['distance_meters']) . ' m';
                        $alerts[] = [
                            'code' => 'GPS_OUTSIDE_SPBU',
                            'severity' => $check['distance_meters'] > 3000 ? 'HIGH' : 'MEDIUM',
                            'title' => 'Koordinat GPS di Luar Radius SPBU Terdaftar',
                            'detail' => "Foto \"{$doc->original_filename}\" diambil {$distText} dari SPBU terdekat ({$check['nearest_spbu']}, batas {$check['radius_meters']} m).",
                            'meta' => $check,
                        ];
                    }
                } elseif ($isImage) {
                    $alerts[] = [
                        'code' => 'MISSING_GPS',
                        'severity' => 'LOW',
                        'title' => 'Koordinat GPS Tidak Tercatat pada Foto Struk',
                        'detail' => "Foto \"{$doc->original_filename}\" tidak menyertakan metadata koordinat GPS lokasi SPBU.",
                        'meta' => ['document_id' => $doc->id],
                    ];
                }
            }
        }

        return [
            'risk_level' => $this->resolveRiskLevel($alerts),
            'score' => $this->calculateRiskScore($alerts),
            'alerts' => $alerts,
            'gps_checks' => $gpsChecks,
        ];
    }

    public function findDuplicateDocumentMatches(?string $sha256, ?string $originalSha256 = null, ?int $excludeClaimId = null): array
    {
        $hashes = array_values(array_unique(array_filter([$sha256, $originalSha256])));
        if (empty($hashes)) {
            return [];
        }

        $query = ClaimDocument::query()
            ->with('claim:id,claim_number,current_state,requester_id', 'claim.requester:id,name')
            ->where(function ($q) use ($hashes) {
                $q->whereIn('checksum_sha256', $hashes)
                    ->orWhereIn('original_checksum_sha256', $hashes);
            })
            ->whereHas('claim', fn ($q) => $q->whereNotIn('current_state', [ClaimState::REJECTED, ClaimState::CANCELLED]));

        if ($excludeClaimId !== null) {
            $query->where('claim_id', '!=', $excludeClaimId);
        }

        return $query->limit(10)->get()->map(fn (ClaimDocument $doc) => [
            'document_id' => $doc->id,
            'claim_id' => $doc->claim_id,
            'claim_number' => $doc->claim?->claim_number,
            'requester_name' => $doc->claim?->requester?->name,
            'filename' => $doc->original_filename,
        ])->all();
    }

    public function evaluateBbmAnomalies(ClaimBbmDetail $bbm): array
    {
        $alerts = [];
        $standard = (float) $bbm->standard_km_per_liter;
        $actual = (float) $bbm->actual_km_per_liter;
        $distance = (float) $bbm->distance_km;
        $lastOdo = $bbm->last_odometer_km !== null ? (float) $bbm->last_odometer_km : null;
        $currOdo = $bbm->current_odometer_km !== null ? (float) $bbm->current_odometer_km : null;

        if ($lastOdo !== null && $currOdo !== null && $currOdo < $lastOdo) {
            $alerts[] = [
                'code' => 'ODOMETER_ROLLBACK',
                'severity' => 'HIGH',
                'title' => 'Anomali Odometer Mundur',
                'detail' => "KM sekarang ({$currOdo} KM) lebih rendah dari KM terakhir ({$lastOdo} KM).",
                'meta' => ['last_odometer_km' => $lastOdo, 'current_odometer_km' => $currOdo],
            ];
        }

        if ($standard > 0 && $actual > 0) {
            if ($actual < ($standard * 0.5)) {
                $alerts[] = [
                    'code' => 'BBM_RATIO_EXTREME_LOW',
                    'severity' => 'HIGH',
                    'title' => 'Konsumsi BBM Jauh Lebih Boros dari Standar',
                    'detail' => sprintf(
                        'Rasio aktual %.2f KM/L kurang dari 50%% standar kendaraan (%.2f KM/L). Periksa kesesuaian liter dan jarak tempuh.',
                        $actual,
                        $standard
                    ),
                    'meta' => ['actual_km_per_liter' => $actual, 'standard_km_per_liter' => $standard],
                ];
            } elseif ($actual > ($standard * 2.5)) {
                $alerts[] = [
                    'code' => 'BBM_RATIO_EXTREME_HIGH',
                    'severity' => 'HIGH',
                    'title' => 'Rasio Odometer vs BBM Tidak Logis (Terlalu Tinggi)',
                    'detail' => sprintf(
                        'Rasio aktual %.2f KM/L melebihi 250%% standar kendaraan (%.2f KM/L), indikasi salah input odometer atau liter.',
                        $actual,
                        $standard
                    ),
                    'meta' => ['actual_km_per_liter' => $actual, 'standard_km_per_liter' => $standard],
                ];
            }
        }

        if ($distance > self::MAX_SINGLE_CLAIM_DISTANCE_KM) {
            $alerts[] = [
                'code' => 'ODOMETER_SPIKE',
                'severity' => 'MEDIUM',
                'title' => 'Lonjakan Jarak Tempuh Tidak Wajar',
                'detail' => sprintf(
                    'Jarak tempuh %.1f KM dalam satu klaim melebihi ambang kewajaran %.0f KM.',
                    $distance,
                    self::MAX_SINGLE_CLAIM_DISTANCE_KM
                ),
                'meta' => ['distance_km' => $distance, 'threshold_km' => self::MAX_SINGLE_CLAIM_DISTANCE_KM],
            ];
        }

        return $alerts;
    }

    public function checkGpsAgainstSpbu(float $latitude, float $longitude, ?Collection $spbuLocations = null): array
    {
        $spbus = $spbuLocations ?? SpbuLocation::where('is_active', true)->get();

        if ($spbus->isEmpty()) {
            return [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'spbu_available' => false,
                'within_radius' => true,
                'nearest_spbu' => null,
                'nearest_spbu_code' => null,
                'distance_meters' => null,
                'radius_meters' => null,
            ];
        }

        $nearest = null;
        $minDistance = PHP_FLOAT_MAX;

        foreach ($spbus as $spbu) {
            $dist = $this->haversineMeters($latitude, $longitude, (float) $spbu->latitude, (float) $spbu->longitude);
            if ($dist < $minDistance) {
                $minDistance = $dist;
                $nearest = $spbu;
            }
        }

        $roundedDist = round($minDistance, 1);

        return [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'spbu_available' => true,
            'within_radius' => $roundedDist <= $nearest->radius_meters,
            'nearest_spbu' => $nearest->name,
            'nearest_spbu_code' => $nearest->code,
            'distance_meters' => $roundedDist,
            'radius_meters' => $nearest->radius_meters,
        ];
    }

    public function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }

    public function getSystemFraudReport(): array
    {
        $activeStates = [ClaimState::REJECTED, ClaimState::CANCELLED];

        // 1. Duplicate photos across active claims (either stored checksum or pre-watermark original checksum)
        $docs = ClaimDocument::query()
            ->with(['claim:id,claim_number,requester_id,current_state', 'claim.requester:id,name'])
            ->whereHas('claim', fn ($q) => $q->whereNotIn('current_state', $activeStates))
            ->get(['id', 'claim_id', 'original_filename', 'checksum_sha256', 'original_checksum_sha256', 'created_at']);

        $byHash = [];
        foreach ($docs as $doc) {
            $key = $doc->original_checksum_sha256 ?: $doc->checksum_sha256;
            if ($key) {
                $byHash[$key][] = $doc;
            }
        }

        $duplicateDocuments = [];
        foreach ($byHash as $hash => $group) {
            $uniqueClaims = collect($group)->unique('claim_id')->values();
            if ($uniqueClaims->count() > 1) {
                $duplicateDocuments[] = [
                    'hash_prefix' => substr($hash, 0, 12),
                    'filenames' => $uniqueClaims->pluck('original_filename')->values()->all(),
                    'claims' => $uniqueClaims->map(fn ($d) => [
                        'claim_id' => $d->claim_id,
                        'claim_number' => $d->claim?->claim_number,
                        'requester_name' => $d->claim?->requester?->name,
                    ])->all(),
                ];
            }
        }

        // 2. Odometer / BBM anomalies
        $bbmRows = ClaimBbmDetail::query()
            ->with(['claim:id,claim_number,requester_id,current_state,claim_date', 'claim.requester:id,name', 'vehicle:id,name,plate_number'])
            ->whereHas('claim', fn ($q) => $q->whereNotIn('current_state', $activeStates))
            ->latest('id')
            ->limit(200)
            ->get();

        $odometerAnomalies = [];
        foreach ($bbmRows as $bbm) {
            $bbmAlerts = $this->evaluateBbmAnomalies($bbm);
            foreach ($bbmAlerts as $alert) {
                $odometerAnomalies[] = [
                    'claim_id' => $bbm->claim_id,
                    'claim_number' => $bbm->claim?->claim_number,
                    'claim_date' => $bbm->claim?->claim_date?->format('Y-m-d'),
                    'requester_name' => $bbm->claim?->requester?->name,
                    'vehicle' => $bbm->vehicle ? "{$bbm->vehicle->name} ({$bbm->vehicle->plate_number})" : '-',
                    'distance_km' => (float) $bbm->distance_km,
                    'fuel_liter' => (float) $bbm->fuel_liter,
                    'actual_km_per_liter' => (float) $bbm->actual_km_per_liter,
                    'standard_km_per_liter' => (float) $bbm->standard_km_per_liter,
                    'code' => $alert['code'],
                    'severity' => $alert['severity'],
                    'title' => $alert['title'],
                    'detail' => $alert['detail'],
                ];
            }
        }

        // 3. GPS SPBU cross-check mismatches
        $activeSpbus = SpbuLocation::where('is_active', true)->get();
        $gpsMismatches = [];
        if ($activeSpbus->isNotEmpty()) {
            $gpsDocs = ClaimDocument::query()
                ->with(['claim:id,claim_number,claim_type,requester_id,current_state', 'claim.requester:id,name'])
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->whereHas('claim', fn ($q) => $q->where('claim_type', ClaimType::BBM)
                    ->whereNotIn('current_state', $activeStates))
                ->latest('id')
                ->limit(200)
                ->get();

            foreach ($gpsDocs as $doc) {
                $check = $this->checkGpsAgainstSpbu((float) $doc->latitude, (float) $doc->longitude, $activeSpbus);
                if (!$check['within_radius']) {
                    $gpsMismatches[] = [
                        'claim_id' => $doc->claim_id,
                        'claim_number' => $doc->claim?->claim_number,
                        'requester_name' => $doc->claim?->requester?->name,
                        'filename' => $doc->original_filename,
                        'latitude' => (float) $doc->latitude,
                        'longitude' => (float) $doc->longitude,
                        'nearest_spbu' => $check['nearest_spbu'],
                        'distance_meters' => $check['distance_meters'],
                        'radius_meters' => $check['radius_meters'],
                    ];
                }
            }
        }

        return [
            'duplicate_documents' => $duplicateDocuments,
            'odometer_anomalies' => $odometerAnomalies,
            'gps_mismatches' => $gpsMismatches,
            'registered_spbu_count' => $activeSpbus->count(),
        ];
    }

    protected function resolveRiskLevel(array $alerts): string
    {
        if (empty($alerts)) {
            return 'NONE';
        }
        $severities = array_column($alerts, 'severity');
        if (in_array('HIGH', $severities, true)) {
            return 'HIGH';
        }
        if (in_array('MEDIUM', $severities, true)) {
            return 'MEDIUM';
        }

        return 'LOW';
    }

    protected function calculateRiskScore(array $alerts): int
    {
        $weights = ['HIGH' => 45, 'MEDIUM' => 25, 'LOW' => 10];
        $score = 0;
        foreach ($alerts as $alert) {
            $score += $weights[$alert['severity']] ?? 10;
        }

        return min(100, $score);
    }
}
