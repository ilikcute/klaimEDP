<?php

namespace App\Http\Controllers;

use App\Models\SpbuLocation;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpbuLocationController extends Controller
{
    public function __construct(protected AuditService $auditService) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => SpbuLocation::orderBy('wilayah')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (!$request->user()->hasRole(['ADMIN', 'EDP_ADM'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:spbu_locations,code',
            'name' => 'required|string|max:150',
            'wilayah' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_meters' => 'nullable|integer|min:50|max:10000',
            'is_active' => 'boolean',
        ]);

        $spbu = SpbuLocation::create([
            ...$validated,
            'radius_meters' => $validated['radius_meters'] ?? 500,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $this->auditService->log($request->user(), 'SPBU_CREATED', SpbuLocation::class, $spbu->id, null, $spbu->toArray());

        return response()->json([
            'success' => true,
            'message' => 'Lokasi SPBU berhasil ditambahkan.',
            'data' => $spbu,
        ], 201);
    }

    public function destroy(Request $request, SpbuLocation $spbuLocation): JsonResponse
    {
        if (!$request->user()->hasRole(['ADMIN', 'EDP_ADM'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $before = $spbuLocation->toArray();
        $spbuLocation->delete();
        $this->auditService->log($request->user(), 'SPBU_DELETED', SpbuLocation::class, $before['id'], $before, null);

        return response()->json([
            'success' => true,
            'message' => 'Lokasi SPBU berhasil dihapus.',
        ]);
    }
}
