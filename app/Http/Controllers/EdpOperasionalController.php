<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class EdpOperasionalController extends Controller
{
    public function __construct(protected AuditService $auditService) {}

    protected function authorizeRead(Request $request): void
    {
        $user = $request->user();
        if (!$user || (!$user->hasRole(['ADMIN', 'EDP_ADM', 'EDP_SUPERVISOR', 'EDP_MANAGER']) && !$user->hasPermission('page.master.edp'))) {
            abort(403, 'Unauthorized.');
        }
    }

    protected function authorizeWrite(Request $request): void
    {
        $user = $request->user();
        if (!$user || (!$user->hasRole(['ADMIN', 'EDP_ADM']) && !$user->hasPermission('user.manage'))) {
            abort(403, 'Unauthorized.');
        }
    }

    protected function findEdpUserOrFail($id): User
    {
        return User::whereHas('roles', fn ($q) => $q->where('name', 'EDP_OPERASIONAL'))->findOrFail($id);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorizeRead($request);

        $query = User::whereHas('roles', function ($q) {
            $q->where('name', 'EDP_OPERASIONAL');
        })->with(['assignedVehicles']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('nik', 'like', "%{$s}%");
            });
        }

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        $users = $query->withCount('claims')
            ->withSum('claims as total_claim_amount', 'total_amount')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeWrite($request);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:255|unique:users,email',
            'nik' => 'nullable|string|max:50|unique:users,nik',
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'is_active' => 'boolean',
            'assigned_vehicle_id' => 'nullable|exists:vehicles,id',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'nik' => !empty($validated['nik']) ? $validated['nik'] : null,
            'password' => Hash::make($validated['password']),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        // Attach EDP_OPERASIONAL role
        $role = Role::firstOrCreate(['name' => 'EDP_OPERASIONAL'], [
            'display_name' => 'EDP Operasional',
            'is_active' => true,
        ]);
        $user->roles()->sync([$role->id]);

        // Connect vehicle if provided
        if (!empty($validated['assigned_vehicle_id'])) {
            Vehicle::where('id', $validated['assigned_vehicle_id'])
                ->update(['assigned_user_id' => $user->id]);
        }

        $this->auditService->log($request->user(), 'EDP_OPERASIONAL_CREATED', User::class, $user->id, null, [
            'email' => $user->email,
            'assigned_vehicle_id' => $validated['assigned_vehicle_id'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Petugas EDP Operasional berhasil didaftarkan.',
            'data' => $user->fresh()->load('assignedVehicles'),
        ], 201);
    }

    public function show(Request $request, $id): JsonResponse
    {
        $this->authorizeRead($request);

        $user = $this->findEdpUserOrFail($id);
        $user->load(['assignedVehicles', 'roles']);
        $user->loadCount('claims');
        $user->total_claim_amount = (float)$user->claims()->sum('total_amount');

        return response()->json([
            'success' => true,
            'data' => $user,
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $this->authorizeWrite($request);

        $user = $this->findEdpUserOrFail($id);

        if ($request->has('password') && empty($request->input('password'))) {
            $request->merge(['password' => null]);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:150',
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'nik' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nik')->ignore($user->id)],
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers()],
            'is_active' => 'boolean',
            'assigned_vehicle_id' => 'nullable|exists:vehicles,id',
        ]);

        $before = ['name' => $user->name, 'email' => $user->email, 'is_active' => $user->is_active];
        $updateData = [];
        if (isset($validated['name'])) $updateData['name'] = $validated['name'];
        if (isset($validated['email'])) $updateData['email'] = strtolower($validated['email']);
        if (array_key_exists('nik', $validated)) $updateData['nik'] = !empty($validated['nik']) ? $validated['nik'] : null;
        if (!empty($validated['password'])) $updateData['password'] = Hash::make($validated['password']);
        if (isset($validated['is_active'])) $updateData['is_active'] = $validated['is_active'];

        $user->update($updateData);

        // Update assigned vehicle
        if (array_key_exists('assigned_vehicle_id', $validated)) {
            // Unassign current vehicles
            Vehicle::where('assigned_user_id', $user->id)->update(['assigned_user_id' => null]);
            // Assign new vehicle if selected
            if (!empty($validated['assigned_vehicle_id'])) {
                Vehicle::where('id', $validated['assigned_vehicle_id'])->update(['assigned_user_id' => $user->id]);
            }
        }

        $this->auditService->log($request->user(), 'EDP_OPERASIONAL_UPDATED', User::class, $user->id, $before, [
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data EDP Operasional berhasil diperbarui.',
            'data' => $user->fresh()->load('assignedVehicles'),
        ]);
    }

    public function destroy(Request $request, $id): JsonResponse
    {
        $this->authorizeWrite($request);

        $user = $this->findEdpUserOrFail($id);
        if ($user->id === $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Tidak dapat menghapus akun sendiri.'], 422);
        }

        // Unassign any vehicles first
        Vehicle::where('assigned_user_id', $user->id)->update(['assigned_user_id' => null]);
        $user->delete();
        $this->auditService->log($request->user(), 'EDP_OPERASIONAL_DELETED', User::class, $user->id, ['email' => $user->email], null);

        return response()->json([
            'success' => true,
            'message' => 'Akun EDP Operasional berhasil dinonaktifkan/dihapus.',
        ]);
    }
}
