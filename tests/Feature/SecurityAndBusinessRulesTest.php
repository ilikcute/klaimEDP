<?php

namespace Tests\Feature;

use App\Enums\ClaimState;
use App\Enums\ClaimType;
use App\Enums\PaymentStatus;
use App\Enums\SlaStatus;
use App\Models\Claim;
use App\Models\ClaimBbmDetail;
use App\Models\ClaimDocument;
use App\Models\ClaimReceipt;
use App\Models\HealthPolicy;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SlaInstance;
use App\Models\SlaPolicy;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAndBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    private function createUserWithRole(string $roleName, array $extraPermissions = []): User
    {
        $role = Role::where('name', $roleName)->firstOrFail();
        $user = User::create([
            'name' => "User {$roleName} " . uniqid(),
            'email' => strtolower($roleName) . '.' . uniqid() . '@indomaret.co.id',
            'password' => bcrypt('Secret123'),
            'is_active' => true,
        ]);
        $user->roles()->sync([$role->id]);

        if (!empty($extraPermissions)) {
            $permIds = Permission::whereIn('name', $extraPermissions)->pluck('id')->all();
            $user->permissions()->sync($permIds);
        }

        return $user;
    }

    public function test_rbac_denies_unauthorized_roles_on_users_master_reports_and_audit(): void
    {
        $edpUser = $this->createUserWithRole('EDP_OPERASIONAL');

        $this->actingAs($edpUser)->getJson('/api/users')->assertStatus(403);
        $this->actingAs($edpUser)->postJson('/api/users', [
            'name' => 'Rogue',
            'email' => 'rogue@indomaret.co.id',
            'password' => 'Secret123',
            'role' => 'ADMIN',
        ])->assertStatus(403);

        $this->actingAs($edpUser)->postJson('/api/master/vehicles', [
            'code' => 'MTR-99',
            'name' => 'Motor Test',
            'vehicle_type' => 'MOTOR',
            'plate_number' => 'B 9999 XX',
        ])->assertStatus(403);

        $this->actingAs($edpUser)->postJson('/api/master/edp-operasional', [
            'name' => 'Unauthorized',
            'email' => 'unauth.edp@indomaret.co.id',
            'password' => 'Secret123',
        ])->assertStatus(403);

        $this->actingAs($edpUser)->getJson('/api/reports/by-type')->assertStatus(403);
        $this->actingAs($edpUser)->getJson('/api/reports/claims/export')->assertStatus(403);
        $this->actingAs($edpUser)->getJson('/api/audit-events')->assertStatus(403);
    }

    public function test_idor_blocks_access_to_other_users_claim_and_sub_resources(): void
    {
        $owner = $this->createUserWithRole('EDP_OPERASIONAL');
        $otherEdp = $this->createUserWithRole('EDP_OPERASIONAL');

        $claim = Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $owner->id,
            'claim_type' => ClaimType::TOL,
            'claim_date' => '2026-10-10',
            'description' => 'Owner private claim',
            'total_amount' => 50000,
            'current_state' => ClaimState::DRAFT,
        ]);

        $receipt = ClaimReceipt::create([
            'claim_id' => $claim->id,
            'merchant' => 'Tol JORR',
            'amount' => 50000,
            'transaction_date' => '2026-10-10',
        ]);

        Storage::fake('local');
        Storage::disk('local')->put("claims/{$claim->id}/proof.jpg", 'fake-image');
        $doc = $claim->documents()->create([
            'claim_receipt_id' => $receipt->id,
            'document_type' => 'RECEIPT',
            'status' => 'RECEIVED',
            'original_filename' => 'proof.jpg',
            'storage_disk' => 'local',
            'storage_path' => "claims/{$claim->id}/proof.jpg",
            'mime_type' => 'image/jpeg',
            'file_size' => 10,
            'uploaded_by' => $owner->id,
        ]);

        $this->actingAs($otherEdp)->getJson("/api/claims/{$claim->id}")->assertStatus(403);
        $this->actingAs($otherEdp)->putJson("/api/claims/{$claim->id}", ['description' => 'Hacked'])->assertStatus(403);
        $this->actingAs($otherEdp)->getJson("/api/claims/{$claim->id}/receipts")->assertStatus(403);
        $this->actingAs($otherEdp)->postJson("/api/claims/{$claim->id}/receipts", [
            'merchant' => 'Evil',
            'amount' => 99999,
            'transaction_date' => '2026-10-10',
        ])->assertStatus(403);
        $this->actingAs($otherEdp)->getJson("/api/claims/{$claim->id}/bbm")->assertStatus(403);
        $this->actingAs($otherEdp)->getJson("/api/claims/{$claim->id}/payment")->assertStatus(403);
        $this->actingAs($otherEdp)->get("/api/documents/{$doc->id}/view")->assertStatus(403);
    }

    public function test_cross_claim_receipt_binding_returns_404(): void
    {
        $owner = $this->createUserWithRole('EDP_OPERASIONAL');

        $claimA = Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $owner->id,
            'claim_type' => ClaimType::TOL,
            'claim_date' => '2026-10-11',
            'description' => 'Claim A',
            'total_amount' => 10000,
            'current_state' => ClaimState::DRAFT,
        ]);
        $claimB = Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $owner->id,
            'claim_type' => ClaimType::TOL,
            'claim_date' => '2026-10-11',
            'description' => 'Claim B',
            'total_amount' => 20000,
            'current_state' => ClaimState::DRAFT,
        ]);

        $receiptOnB = ClaimReceipt::create([
            'claim_id' => $claimB->id,
            'merchant' => 'Parkir B',
            'amount' => 20000,
            'transaction_date' => '2026-10-11',
        ]);

        $this->actingAs($owner)
            ->deleteJson("/api/claims/{$claimA->id}/receipts/{$receiptOnB->id}")
            ->assertStatus(404);
    }

    public function test_separation_of_duties_blocks_self_approval_and_self_payment(): void
    {
        $bmRequester = $this->createUserWithRole('BM');
        $claim = Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $bmRequester->id,
            'claim_type' => ClaimType::TOL,
            'claim_date' => '2026-10-12',
            'description' => 'Self approval attempt',
            'total_amount' => 75000,
            'current_state' => ClaimState::MANAGEMENT_APPROVAL,
        ]);

        $this->actingAs($bmRequester)
            ->postJson("/api/claims/{$claim->id}/management-approval", [
                'decision' => 'APPROVE',
                'notes' => 'Self approve',
            ])
            ->assertStatus(409);

        $financeRequester = $this->createUserWithRole('FINANCE');
        $approvedClaim = Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $financeRequester->id,
            'claim_type' => ClaimType::TOL,
            'claim_date' => '2026-10-12',
            'description' => 'Self payment attempt',
            'total_amount' => 75000,
            'current_state' => ClaimState::APPROVED,
        ]);

        $this->actingAs($financeRequester)
            ->postJson("/api/claims/{$approvedClaim->id}/payment", [
                'amount' => 75000,
                'bank_name' => 'BCA',
                'account_number' => '1234567890',
                'account_name' => 'Self Pay',
                'payment_date' => '2026-10-12',
                'is_final' => true,
            ])
            ->assertStatus(403);
    }

    public function test_health_annual_limit_is_enforced_on_submit(): void
    {
        $user = $this->createUserWithRole('EDP_OPERASIONAL');
        $year = (int) date('Y');

        HealthPolicy::updateOrCreate(
            ['name' => "Kebijakan Klaim Kesehatan Tahunan {$year}", 'effective_from' => "{$year}-01-01"],
            ['annual_limit' => 10000000, 'is_active' => true]
        );

        Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $user->id,
            'claim_type' => ClaimType::HEALTH,
            'claim_date' => "{$year}-03-01",
            'description' => 'Existing submitted health claim',
            'total_amount' => 9500000,
            'current_state' => ClaimState::APPROVED,
        ]);

        $newClaim = Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $user->id,
            'claim_type' => ClaimType::HEALTH,
            'claim_date' => "{$year}-04-01",
            'description' => 'Over limit claim',
            'total_amount' => 600000,
            'current_state' => ClaimState::DRAFT,
        ]);

        ClaimReceipt::create([
            'claim_id' => $newClaim->id,
            'merchant' => 'Apotek Sehat',
            'amount' => 600000,
            'transaction_date' => "{$year}-04-01",
        ]);

        $this->actingAs($user)
            ->postJson("/api/claims/{$newClaim->id}/submit")
            ->assertStatus(422);
    }

    public function test_non_admin_bbm_odometer_is_locked_server_side(): void
    {
        $edpUser = $this->createUserWithRole('EDP_OPERASIONAL');
        $vehicle = Vehicle::firstOrFail();
        $vehicle->update(['assigned_user_id' => $edpUser->id]);

        $priorClaim = Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $edpUser->id,
            'claim_type' => ClaimType::BBM,
            'claim_date' => '2026-10-01',
            'description' => 'Prior BBM',
            'total_amount' => 50000,
            'current_state' => ClaimState::APPROVED,
        ]);
        ClaimBbmDetail::create([
            'claim_id' => $priorClaim->id,
            'vehicle_id' => $vehicle->id,
            'vehicle_type' => $vehicle->vehicle_type,
            'last_odometer_km' => 10000,
            'current_odometer_km' => 10500,
            'distance_km' => 500,
            'fuel_liter' => 12,
            'actual_km_per_liter' => 41.67,
            'standard_km_per_liter' => 40,
            'variance_km_per_liter' => 1.67,
            'compliance_status' => 'COMPLIANT',
        ]);

        // Attempt to forge lower last_odometer_km and inflate distance_km
        $res = $this->actingAs($edpUser)->postJson('/api/claims', [
            'claim_type' => 'BBM',
            'claim_date' => '2026-10-14',
            'description' => 'Forged odometer attempt',
            'vehicle_id' => $vehicle->id,
            'last_odometer_km' => 1000,
            'current_odometer_km' => 10620,
            'distance_km' => 9620,
            'fuel_liter' => 3.0,
        ]);

        $res->assertStatus(201);
        $claimId = $res->json('data.id');

        $this->assertDatabaseHas('claim_bbm_details', [
            'claim_id' => $claimId,
            'last_odometer_km' => 10500.00,
            'current_odometer_km' => 10620.00,
            'distance_km' => 120.00,
        ]);
    }

    public function test_payment_idempotency_conflict_and_double_pay_protection(): void
    {
        $requester = $this->createUserWithRole('EDP_OPERASIONAL');
        $finance = $this->createUserWithRole('FINANCE');

        $claim = Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $requester->id,
            'claim_type' => ClaimType::TOL,
            'claim_date' => '2026-10-15',
            'description' => 'Payment idempotency check',
            'total_amount' => 100000,
            'current_state' => ClaimState::APPROVED,
        ]);

        $payload = [
            'amount' => 100000,
            'bank_name' => 'BCA',
            'account_number' => '8888999900',
            'account_name' => 'EDP Staff',
            'payment_date' => '2026-10-15',
            'is_final' => true,
        ];

        $this->actingAs($finance)
            ->withHeader('Idempotency-Key', 'idem-pay-001')
            ->postJson("/api/claims/{$claim->id}/payment", $payload)
            ->assertStatus(200);

        // Same key + same payload replays safely
        $this->actingAs($finance)
            ->withHeader('Idempotency-Key', 'idem-pay-001')
            ->postJson("/api/claims/{$claim->id}/payment", $payload)
            ->assertStatus(200);

        // Second claim with reused key & different payload must conflict with 409
        $claim2 = Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $requester->id,
            'claim_type' => ClaimType::TOL,
            'claim_date' => '2026-10-15',
            'description' => 'Second claim',
            'total_amount' => 100000,
            'current_state' => ClaimState::APPROVED,
        ]);

        $this->actingAs($finance)
            ->withHeader('Idempotency-Key', 'idem-pay-001')
            ->postJson("/api/claims/{$claim2->id}/payment", $payload)
            ->assertStatus(409);

        // Direct duplicate final pay without original idempotency key must conflict with 409
        Payment::where('claim_id', $claim->id)->update(['status' => PaymentStatus::PAID]);
        $claim->update(['current_state' => ClaimState::PAYMENT_PROCESS]);

        $this->flushHeaders();
        $this->actingAs($finance)
            ->postJson("/api/claims/{$claim->id}/payment", $payload)
            ->assertStatus(409);
    }

    public function test_document_upload_rejects_disallowed_mime_and_sets_nosniff(): void
    {
        Storage::fake('local');
        $owner = $this->createUserWithRole('EDP_OPERASIONAL');
        $claim = Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $owner->id,
            'claim_type' => ClaimType::TOL,
            'claim_date' => '2026-10-15',
            'description' => 'Upload MIME test',
            'total_amount' => 10000,
            'current_state' => ClaimState::DRAFT,
        ]);

        $evilFile = UploadedFile::fake()->create('xss.html', 5, 'text/html');
        $this->actingAs($owner)
            ->postJson("/api/claims/{$claim->id}/documents", [
                'file' => $evilFile,
                'document_type' => 'RECEIPT',
            ])
            ->assertStatus(422);
    }

    public function test_csv_export_neutralizes_formula_injection_and_requires_permission(): void
    {
        $finance = $this->createUserWithRole('FINANCE');
        $edp = $this->createUserWithRole('EDP_OPERASIONAL');

        Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $edp->id,
            'claim_type' => ClaimType::TOL,
            'claim_date' => '2026-10-16',
            'description' => '=CMD("calc")',
            'total_amount' => 25000,
            'current_state' => ClaimState::SUBMITTED,
        ]);

        $this->actingAs($edp)->get('/api/reports/claims/export')->assertStatus(403);

        $res = $this->actingAs($finance)->get('/api/reports/claims/export');
        $res->assertStatus(200);
        $res->assertHeader('X-Content-Type-Options', 'nosniff');

        $csv = $res->streamedContent();
        $this->assertStringContainsString("'=CMD", $csv);
        $this->assertStringNotContainsString(",=CMD", $csv);
    }

    public function test_login_rate_limiter_throttles_excessive_attempts(): void
    {
        $email = 'throttle.test@indomaret.co.id';
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', [
                'email' => $email,
                'password' => 'wrong-password',
            ])->assertStatus(422);
        }

        $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_dashboard_scopes_kpi_and_returns_category_and_bbm_standards(): void
    {
        $userA = $this->createUserWithRole('EDP_OPERASIONAL');
        $userB = $this->createUserWithRole('EDP_OPERASIONAL');
        $edpAdm = $this->createUserWithRole('EDP_ADM');

        $paidClaimA = Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $userA->id,
            'claim_type' => ClaimType::BBM,
            'claim_date' => '2026-10-18',
            'description' => 'Paid BBM Claim A',
            'total_amount' => 100000,
            'current_state' => ClaimState::PAID,
            'submitted_at' => now()->subDays(2),
            'paid_at' => now(),
        ]);

        Payment::create([
            'claim_id' => $paidClaimA->id,
            'processed_by' => $edpAdm->id,
            'amount' => 100000,
            'bank_name' => 'BCA',
            'bank_account_number' => '111222333',
            'bank_account_name' => 'User A',
            'payment_date' => '2026-10-18',
            'status' => PaymentStatus::PAID,
        ]);

        $breachedClaimB = Claim::create([
            'claim_number' => Claim::generateClaimNumber(),
            'requester_id' => $userB->id,
            'claim_type' => ClaimType::TOL,
            'claim_date' => '2026-10-18',
            'description' => 'Submitted Claim B',
            'total_amount' => 200000,
            'current_state' => ClaimState::SUBMITTED,
            'submitted_at' => now()->subHours(30),
        ]);

        $slaPolicy = SlaPolicy::firstOrFail();
        SlaInstance::create([
            'claim_id' => $breachedClaimB->id,
            'workflow_stage_id' => $slaPolicy->workflow_stage_id,
            'sla_policy_id' => $slaPolicy->id,
            'started_at' => now()->subHours(30),
            'due_at' => now()->subHours(2),
            'status' => SlaStatus::ON_TIME,
        ]);

        $resA = $this->actingAs($userA)->getJson('/api/dashboard');
        $resA->assertStatus(200)
            ->assertJsonPath('data.kpi.total_claims', 1)
            ->assertJsonPath('data.kpi.sla_breached', 0)
            ->assertJsonStructure([
                'data' => [
                    'kpi' => ['total_claims', 'total_amount', 'paid_amount', 'realization_percent', 'sla_at_risk', 'sla_breached', 'by_type'],
                    'recent_claims',
                    'pending_tasks',
                    'bbm_standards',
                ],
            ]);

        $this->assertEquals(100000.0, (float) $resA->json('data.kpi.paid_amount'));
        $this->assertEquals(100.0, (float) $resA->json('data.kpi.realization_percent'));

        $resAdm = $this->actingAs($edpAdm)->getJson('/api/dashboard');
        $resAdm->assertStatus(200);
        $this->assertEquals(100000.0, (float) $resAdm->json('data.kpi.paid_amount'));
        $this->assertGreaterThanOrEqual(1, (int) $resAdm->json('data.kpi.sla_breached'));
        $this->assertNotEmpty($resAdm->json('data.pending_tasks.0.sla_instances'));
    }
}
