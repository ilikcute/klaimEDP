<?php

namespace App\Http\Controllers;

use App\Enums\ClaimState;
use App\Enums\ClaimType;
use App\Models\BbmStandard;
use App\Models\Claim;
use App\Models\ClaimBbmDetail;
use App\Models\Vehicle;
use App\Services\AuditService;
use App\Services\BbmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BbmController extends Controller
{
    public function __construct(
        protected BbmService $bbmService,
        protected AuditService $auditService
    ) {}

    public function getStandards(): JsonResponse
    {
        $standards = BbmStandard::latest('effective_from')->get();

        return response()->json([
            'success' => true,
            'data' => $standards,
        ]);
    }

    public function storeStandard(Request $request): JsonResponse
    {
        if (!$request->user()->hasRole('ADMIN')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'vehicle_type' => 'required|in:MOTOR,CAR',
            'standard_km_per_liter' => 'required|numeric|min:1',
            'effective_from' => 'required|date',
            'effective_until' => 'nullable|date|after:effective_from',
            'is_active' => 'boolean',
        ]);

        $standard = BbmStandard::create($validated);
        $this->auditService->log($request->user(), 'BBM_STANDARD_CREATED', BbmStandard::class, $standard->id, null, $standard->toArray());

        return response()->json([
            'success' => true,
            'message' => 'Standar BBM berhasil disimpan.',
            'data' => $standard,
        ], 201);
    }

    public function getVehicles(Request $request): JsonResponse
    {
        $vehicles = Vehicle::with('assignedUser:id,name')->usableBy($request->user())->get();

        // Latest odometer row per vehicle (same rule as BbmService::getLatestVehicleOdometer), only for the vehicles shown
        $latestIds = ClaimBbmDetail::whereIn('vehicle_id', $vehicles->pluck('id'))
            ->whereNotNull('current_odometer_km')
            ->whereHas('claim', fn ($q) => $q->whereNotIn('current_state', [ClaimState::REJECTED, ClaimState::CANCELLED]))
            ->groupBy('vehicle_id')
            ->selectRaw('MAX(id)');
        $latestOdometers = ClaimBbmDetail::select('id', 'vehicle_id', 'current_odometer_km')
            ->whereIn('id', $latestIds)
            ->get()
            ->keyBy('vehicle_id');

        $vehicles = $vehicles
            ->map(function ($vehicle) use ($latestOdometers) {
                $lastBbm = $latestOdometers->get($vehicle->id);
                $vehicle->last_odometer_km = $lastBbm
                    ? (float) $lastBbm->current_odometer_km
                    : ($vehicle->initial_odometer_km !== null ? (float) $vehicle->initial_odometer_km : null);

                return $vehicle;
            });

        return response()->json([
            'success' => true,
            'data' => $vehicles,
        ]);
    }

    public function getClaimBbm(Request $request, Claim $claim): JsonResponse
    {
        if (!$claim->canBeViewedBy($request->user())) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $claim->bbmDetail()->with('vehicle')->first(),
        ]);
    }

    public function updateClaimBbm(Request $request, Claim $claim): JsonResponse
    {
        $user = $request->user();

        if ($claim->claim_type !== ClaimType::BBM) {
            return response()->json([
                'success' => false,
                'message' => 'Detail BBM hanya berlaku untuk klaim bertipe BBM.',
            ], 422);
        }

        if (!$claim->current_state->isEditable() && !$user->hasRole('ADMIN')) {
            return response()->json([
                'success' => false,
                'message' => 'Detail BBM tidak dapat diubah pada status saat ini.',
            ], 422);
        }

        if (!$claim->canBeEditedBy($user) && !$user->hasRole('ADMIN')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'distance_km' => 'required|numeric|min:0.1',
            'fuel_liter' => 'required|numeric|min:0.01',
            'last_odometer_km' => 'nullable|numeric|min:0',
            'current_odometer_km' => 'nullable|numeric|min:0',
        ]);

        $vehicleId = (int) $validated['vehicle_id'];

        // Vehicle must belong to the claim owner (ADMIN may pick any active vehicle)
        $vehicleOwner = $user->hasRole('ADMIN') ? $user : ($claim->requester ?? $user);
        if (!Vehicle::usableBy($vehicleOwner)->whereKey($vehicleId)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kendaraan yang dipilih bukan kendaraan dinas pemilik klaim atau sudah tidak aktif.',
            ], 403);
        }

        $lastOdometer = isset($validated['last_odometer_km']) ? (float) $validated['last_odometer_km'] : null;
        $currentOdometer = isset($validated['current_odometer_km']) ? (float) $validated['current_odometer_km'] : null;

        if (!$user->hasRole('ADMIN')) {
            $serverLast = $this->bbmService->getLatestVehicleOdometer($vehicleId);
            if ($serverLast !== null) {
                $lastOdometer = $serverLast;
            }
        }

        if ($currentOdometer !== null && $lastOdometer !== null && $currentOdometer < $lastOdometer) {
            return response()->json([
                'success' => false,
                'message' => 'KM spedometer saat ini tidak boleh lebih kecil dari KM terakhir.',
            ], 422);
        }

        $distanceKm = ($currentOdometer !== null && $lastOdometer !== null)
            ? round($currentOdometer - $lastOdometer, 2)
            : (float) $validated['distance_km'];

        $before = $claim->bbmDetail?->toArray();
        $detail = $this->bbmService->calculateAndAttach(
            $claim,
            $vehicleId,
            $distanceKm,
            (float) $validated['fuel_liter'],
            $lastOdometer,
            $currentOdometer
        );

        $this->auditService->log($user, 'BBM_DETAIL_UPDATED', Claim::class, $claim->id, $before, $detail->toArray());

        return response()->json([
            'success' => true,
            'message' => 'Detail BBM berhasil diperbarui.',
            'data' => $detail->load('vehicle'),
        ]);
    }
}
