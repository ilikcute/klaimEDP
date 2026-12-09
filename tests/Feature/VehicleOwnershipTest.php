<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleOwnershipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    private function bbmPayload(int $vehicleId): array
    {
        return [
            'claim_type' => 'BBM',
            'claim_date' => '2026-12-08',
            'description' => 'Supervisi toko',
            'vehicle_id' => $vehicleId,
            'distance_km' => 40,
            'fuel_liter' => 1.0,
        ];
    }

    public function test_user_only_sees_own_active_vehicles(): void
    {
        $fandi = User::where('email', 'fandi@indomaret.co.id')->firstOrFail();

        $res = $this->actingAs($fandi)->getJson('/api/vehicles')->assertOk();

        $this->assertEquals(['MTR-01'], collect($res->json('data'))->map(fn ($v) => Vehicle::find($v['id'])->code)->all());
        $this->assertStringNotContainsString('@', json_encode($res->json('data.0.assigned_user')));
    }

    public function test_user_without_assigned_vehicle_gets_empty_list_and_pool_vehicles_stay_hidden(): void
    {
        $user = User::create([
            'name' => 'Tanpa Kendaraan',
            'email' => 'nokendaraan@indomaret.co.id',
            'password' => bcrypt('Secret123'),
            'is_active' => true,
        ]);
        $user->roles()->sync([Role::where('name', 'EDP_OPERASIONAL')->value('id')]);

        $this->actingAs($user)->getJson('/api/vehicles')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_admin_sees_all_active_vehicles_but_not_inactive_ones(): void
    {
        $admin = User::where('email', 'admin@indomaret.co.id')->firstOrFail();
        Vehicle::where('code', 'MOB-02')->update(['is_active' => false]);

        $codes = collect($this->actingAs($admin)->getJson('/api/vehicles')->assertOk()->json('data'))
            ->map(fn ($v) => Vehicle::find($v['id'])->code)->sort()->values()->all();

        $this->assertEquals(['MOB-01', 'MTR-01', 'MTR-02'], $codes);
    }

    public function test_cannot_create_bbm_claim_with_other_users_pool_or_inactive_vehicle(): void
    {
        $fandi = User::where('email', 'fandi@indomaret.co.id')->firstOrFail();
        $before = Claim::count();

        foreach (['MOB-01', 'MTR-02'] as $code) { // other user's vehicle, pool vehicle
            $this->actingAs($fandi)
                ->postJson('/api/claims', $this->bbmPayload(Vehicle::where('code', $code)->value('id')))
                ->assertStatus(403);
        }

        Vehicle::where('code', 'MTR-01')->update(['is_active' => false]);
        $this->actingAs($fandi)
            ->postJson('/api/claims', $this->bbmPayload(Vehicle::where('code', 'MTR-01')->value('id')))
            ->assertStatus(403);

        $this->assertSame($before, Claim::count());
    }

    public function test_user_can_create_bbm_claim_with_own_vehicle(): void
    {
        $fandi = User::where('email', 'fandi@indomaret.co.id')->firstOrFail();

        $this->actingAs($fandi)
            ->postJson('/api/claims', $this->bbmPayload(Vehicle::where('code', 'MTR-01')->value('id')))
            ->assertStatus(201);
    }

    public function test_updating_bbm_detail_enforces_ownership_but_admin_may_pick_any_vehicle(): void
    {
        $fandi = User::where('email', 'fandi@indomaret.co.id')->firstOrFail();
        $admin = User::where('email', 'admin@indomaret.co.id')->firstOrFail();
        $claimId = $this->actingAs($fandi)
            ->postJson('/api/claims', $this->bbmPayload(Vehicle::where('code', 'MTR-01')->value('id')))
            ->assertStatus(201)->json('data.id');
        $foreignVehicleId = Vehicle::where('code', 'MOB-01')->value('id');
        $update = ['vehicle_id' => $foreignVehicleId, 'distance_km' => 40, 'fuel_liter' => 3];

        $this->actingAs($fandi)->putJson("/api/claims/{$claimId}/bbm", $update)->assertStatus(403);
        $this->actingAs($admin)->putJson("/api/claims/{$claimId}/bbm", $update)->assertOk();
    }

    public function test_initial_odometer_is_used_before_first_claim_and_advances_after_claim(): void
    {
        $fandi = User::where('email', 'fandi@indomaret.co.id')->firstOrFail();
        $admin = User::where('email', 'admin@indomaret.co.id')->firstOrFail();
        $vehicle = Vehicle::where('code', 'MTR-01')->firstOrFail();

        $this->actingAs($admin)
            ->putJson("/api/master/vehicles/{$vehicle->id}", ['initial_odometer_km' => 27527])
            ->assertOk()
            ->assertJsonPath('data.initial_odometer_km', 27527);

        $vehRes = $this->actingAs($fandi)->getJson('/api/vehicles')->assertOk();
        $this->assertEquals(27527.0, (float) $vehRes->json('data.0.last_odometer_km'));

        // Non-admin first claim is locked server-side to initial_odometer_km (27527)
        $claimRes = $this->actingAs($fandi)->postJson('/api/claims', [
            'claim_type' => 'BBM',
            'claim_date' => '2026-12-09',
            'description' => 'Klaim BBM perdana',
            'vehicle_id' => $vehicle->id,
            'last_odometer_km' => 1000,
            'current_odometer_km' => 27650,
            'distance_km' => 26650,
            'fuel_liter' => 3.0,
        ])->assertStatus(201);

        $this->assertDatabaseHas('claim_bbm_details', [
            'claim_id' => $claimRes->json('data.id'),
            'last_odometer_km' => 27527.00,
            'current_odometer_km' => 27650.00,
            'distance_km' => 123.00,
        ]);

        // Subsequent vehicle lookup advances to latest claim's current_odometer_km (27650)
        $nextVehRes = $this->actingAs($fandi)->getJson('/api/vehicles')->assertOk();
        $this->assertEquals(27650.0, (float) $nextVehRes->json('data.0.last_odometer_km'));
    }
}
