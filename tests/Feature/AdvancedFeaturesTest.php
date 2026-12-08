<?php

namespace Tests\Feature;

use App\Enums\ClaimState;
use App\Enums\ClaimType;
use App\Models\Claim;
use App\Models\ClaimBbmDetail;
use App\Models\ClaimDocument;
use App\Models\SpbuLocation;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdvancedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    public function test_fraud_detection_catches_duplicate_photo_hash_odometer_anomaly_and_gps_outside_spbu(): void
    {
        Storage::fake('local');

        $admin = User::where('email', 'admin@indomaret.co.id')->firstOrFail();
        $requester = User::where('email', 'fandi@indomaret.co.id')->firstOrFail();
        $vehicle = Vehicle::where('code', 'MTR-01')->firstOrFail();

        $claim1 = Claim::create([
            'claim_number' => 'CLM-202612-0901',
            'requester_id' => $requester->id,
            'claim_type' => ClaimType::BBM,
            'claim_date' => now()->toDateString(),
            'description' => 'Klaim BBM 1',
            'total_amount' => 100000,
            'current_state' => ClaimState::DRAFT,
        ]);

        $claim2 = Claim::create([
            'claim_number' => 'CLM-202612-0902',
            'requester_id' => $requester->id,
            'claim_type' => ClaimType::BBM,
            'claim_date' => now()->toDateString(),
            'description' => 'Klaim BBM 2 Anomali',
            'total_amount' => 100000,
            'current_state' => ClaimState::DRAFT,
        ]);

        // Motor standard is 40 KM/L; 100 KM / 10 L = 10 KM/L (< 50% standard -> HIGH anomaly)
        ClaimBbmDetail::create([
            'claim_id' => $claim2->id,
            'vehicle_id' => $vehicle->id,
            'vehicle_type' => $vehicle->vehicle_type,
            'last_odometer_km' => 1000,
            'current_odometer_km' => 1100,
            'distance_km' => 100,
            'fuel_liter' => 10,
            'actual_km_per_liter' => 10,
            'standard_km_per_liter' => 40,
            'variance_km_per_liter' => -30,
        ]);

        $sharedOriginalHash = str_repeat('a', 64);

        // Upload on Claim 1 at exact seeded Bantul SPBU coordinate (-7.856200, 110.354900)
        $res1 = $this->actingAs($requester)->post('/api/claims/' . $claim1->id . '/documents', [
            'file' => UploadedFile::fake()->image('struk1.jpg', 100, 100),
            'document_type' => 'RECEIPT',
            'original_checksum_sha256' => $sharedOriginalHash,
            'latitude' => -7.856200,
            'longitude' => 110.354900,
        ]);
        $res1->assertStatus(201);
        $this->assertEmpty($res1->json('fraud_warnings'));

        // Upload matching original hash on Claim 2 far away from any SPBU (Jakarta coords)
        $res2 = $this->actingAs($requester)->post('/api/claims/' . $claim2->id . '/documents', [
            'file' => UploadedFile::fake()->image('struk2.jpg', 120, 120),
            'document_type' => 'RECEIPT',
            'original_checksum_sha256' => $sharedOriginalHash,
            'latitude' => -6.200000,
            'longitude' => 106.816666,
        ]);
        $res2->assertStatus(201);
        $this->assertNotEmpty($res2->json('fraud_warnings'));
        $this->assertEquals('DUPLICATE_DOCUMENT_HASH', $res2->json('fraud_warnings.0.code'));

        // Claim 1 GPS check should be within radius
        $show1 = $this->actingAs($admin)->getJson('/api/claims/' . $claim1->id);
        $show1->assertStatus(200);
        $this->assertTrue($show1->json('data.fraud_analysis.gps_checks.0.within_radius'));

        // Claim 2 should flag duplicate photo, extreme low BBM ratio, and GPS outside SPBU
        $show2 = $this->actingAs($admin)->getJson('/api/claims/' . $claim2->id);
        $show2->assertStatus(200);
        $alertCodes = collect($show2->json('data.fraud_analysis.alerts'))->pluck('code')->all();
        $this->assertEquals('HIGH', $show2->json('data.fraud_analysis.risk_level'));
        $this->assertContains('DUPLICATE_DOCUMENT_HASH', $alertCodes);
        $this->assertContains('BBM_RATIO_EXTREME_LOW', $alertCodes);
        $this->assertContains('GPS_OUTSIDE_SPBU', $alertCodes);

        // Unified fraud report aggregates all 3 buckets
        $report = $this->actingAs($admin)->getJson('/api/reports/duplicates');
        $report->assertStatus(200);
        $this->assertNotEmpty($report->json('data.duplicate_documents'));
        $this->assertNotEmpty($report->json('data.odometer_anomalies'));
        $this->assertNotEmpty($report->json('data.gps_mismatches'));
    }

    public function test_spbu_location_crud_enforces_rbac(): void
    {
        $edp = User::where('email', 'fandi@indomaret.co.id')->firstOrFail();
        $admin = User::where('email', 'admin@indomaret.co.id')->firstOrFail();

        $this->actingAs($edp)->getJson('/api/spbu-locations')->assertStatus(200);
        $this->actingAs($edp)->postJson('/api/spbu-locations', [
            'code' => '44.999.01',
            'name' => 'SPBU Unauthorized',
            'latitude' => -7.7,
            'longitude' => 110.3,
        ])->assertStatus(403);

        $created = $this->actingAs($admin)->postJson('/api/spbu-locations', [
            'code' => '44.999.01',
            'name' => 'SPBU Test Sleman',
            'wilayah' => 'Sleman',
            'latitude' => -7.7123,
            'longitude' => 110.3556,
            'radius_meters' => 400,
        ]);
        $created->assertStatus(201);
        $spbuId = $created->json('data.id');

        $this->actingAs($edp)->deleteJson("/api/spbu-locations/{$spbuId}")->assertStatus(403);
        $this->actingAs($admin)->deleteJson("/api/spbu-locations/{$spbuId}")->assertStatus(200);
        $this->assertDatabaseMissing('spbu_locations', ['id' => $spbuId]);
    }

    public function test_notification_service_dispatches_whatsapp_and_telegram_safely(): void
    {
        Http::fake([
            'api.fonnte.com/*' => Http::response(['status' => true], 200),
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        config()->set('services.whatsapp.endpoint', 'https://api.fonnte.com/send');
        config()->set('services.whatsapp.token', 'wa-test-token');
        config()->set('services.telegram.bot_token', 'tg-test-token');

        $user = User::where('email', 'fandi@indomaret.co.id')->firstOrFail();
        $user->update([
            'phone' => '0812-3456-7890',
            'telegram_chat_id' => '987654321',
        ]);

        $service = app(NotificationService::class);
        $notif = $service->notify($user, 'CLAIM_APPROVED', 'Klaim Disetujui', 'Klaim CLM-001 disetujui.', Claim::class, 1);

        $this->assertDatabaseHas('notifications', ['id' => $notif->id, 'user_id' => $user->id]);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api.fonnte.com/send')
                && $request->hasHeader('Authorization', 'wa-test-token')
                && $request['target'] === '6281234567890'
                && str_contains($request['message'], 'Klaim Disetujui');
        });

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api.telegram.org/bottg-test-token/sendMessage')
                && $request['chat_id'] === '987654321'
                && str_contains($request['text'], 'Klaim CLM-001 disetujui.');
        });
    }

    public function test_analytics_endpoint_returns_regional_heatmap_sla_bottleneck_and_forecast(): void
    {
        $edp = User::where('email', 'fandi@indomaret.co.id')->firstOrFail();
        $edp2 = User::where('email', 'amri@indomaret.co.id')->firstOrFail();
        $manager = User::where('email', 'manager@indomaret.co.id')->firstOrFail();

        // Seed 3 months of spending across 2 regions
        foreach ([2 => 200000, 1 => 300000, 0 => 400000] as $monthsAgo => $amount) {
            Claim::create([
                'claim_number' => 'CLM-ANL-' . $monthsAgo . '-1',
                'requester_id' => $edp->id,
                'claim_type' => ClaimType::BBM,
                'claim_date' => Carbon::now()->subMonths($monthsAgo)->toDateString(),
                'description' => 'Rutin Bantul',
                'total_amount' => $amount,
                'current_state' => ClaimState::PAID,
            ]);
        }

        Claim::create([
            'claim_number' => 'CLM-ANL-0-2',
            'requester_id' => $edp2->id,
            'claim_type' => ClaimType::TOL,
            'claim_date' => Carbon::now()->toDateString(),
            'description' => 'Tol Yogya',
            'total_amount' => 150000,
            'current_state' => ClaimState::SUBMITTED,
        ]);

        $this->actingAs($edp)->getJson('/api/reports/analytics')->assertStatus(403);

        $res = $this->actingAs($manager)->getJson('/api/reports/analytics?months=6');
        $res->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'heatmap' => ['total_regions', 'top_region', 'regions'],
                    'forecast' => ['next_period', 'predicted_amount', 'predicted_claim_count', 'trend_direction', 'by_category', 'history'],
                    'sla' => ['metrics', 'stage_breakdown'],
                ],
            ]);

        $this->assertEquals('Bantul', $res->json('data.heatmap.top_region.wilayah'));
        $this->assertGreaterThan(0, $res->json('data.forecast.predicted_amount'));
    }

    public function test_claim_detail_includes_scoped_audit_events_for_visual_timeline(): void
    {
        Storage::fake('local');

        $requester = User::where('email', 'fandi@indomaret.co.id')->firstOrFail();

        $createRes = $this->actingAs($requester)->postJson('/api/claims', [
            'claim_type' => 'TOL',
            'claim_date' => now()->toDateString(),
            'description' => 'Audit Timeline Check',
        ]);
        $createRes->assertStatus(201);
        $claimId = $createRes->json('data.id');

        $this->actingAs($requester)->post("/api/claims/{$claimId}/documents", [
            'file' => UploadedFile::fake()->image('tol.jpg', 80, 80),
            'document_type' => 'RECEIPT',
        ])->assertStatus(201);

        $show = $this->actingAs($requester)->getJson("/api/claims/{$claimId}");
        $show->assertStatus(200);
        $eventTypes = collect($show->json('data.audit_events'))->pluck('event_type')->all();
        $this->assertContains('CLAIM_CREATED', $eventTypes);
        $this->assertContains('DOCUMENT_UPLOADED', $eventTypes);
    }
}
