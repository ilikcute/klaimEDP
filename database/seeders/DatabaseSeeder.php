<?php

namespace Database\Seeders;

use App\Enums\ApprovalRule;
use App\Enums\VehicleType;
use App\Models\ApprovalPolicy;
use App\Models\BbmStandard;
use App\Models\HealthPolicy;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SlaPolicy;
use App\Models\SpbuLocation;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowStage;
use App\Models\WorkflowTransition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. ROLES
        $rolesData = [
            ['name' => 'ADMIN', 'display_name' => 'System Administrator', 'description' => 'Akses penuh administrasi dan konfigurasi sistem'],
            ['name' => 'EDP_OPERASIONAL', 'display_name' => 'EDP Operasional', 'description' => 'Pembuat klaim operasional lapangan'],
            ['name' => 'EDP_ADM', 'display_name' => 'EDP Administrasi', 'description' => 'Pencatatan dan review administratif awal'],
            ['name' => 'EDP_SUPERVISOR', 'display_name' => 'EDP Supervisor', 'description' => 'Verifikasi teknis dan operasional klaim'],
            ['name' => 'EDP_MANAGER', 'display_name' => 'EDP Manager', 'description' => 'Verifikasi manajerial dan kepatuhan anggaran'],
            ['name' => 'FINANCE', 'display_name' => 'GA & Finance', 'description' => 'Verifikasi keuangan dan eksekusi pembayaran'],
            ['name' => 'DBM', 'display_name' => 'Deputy Branch Manager (DBM)', 'description' => 'Management approver cabang'],
            ['name' => 'BM', 'display_name' => 'Branch Manager (BM)', 'description' => 'Management approver cabang'],
        ];

        $roles = [];
        foreach ($rolesData as $r) {
            $roles[$r['name']] = Role::updateOrCreate(['name' => $r['name']], $r);
        }

        // 2. PERMISSIONS
        $permissionsList = [
            'claim.view',
            'claim.view.own',
            'claim.create',
            'claim.update',
            'claim.update.own_draft',
            'claim.submit',
            'claim.submit.own',
            'claim.review',
            'claim.verify',
            'claim.finance_verify',
            'claim.approve',
            'claim.reject',
            'claim.request_revision',
            'claim.pay',
            'claim.manage',
            'receipt.create',
            'receipt.update.own',
            'receipt.manage',
            'receipt.view',
            'document.upload.own',
            'document.view.own',
            'document.upload',
            'document.view',
            'document.manage',
            'history.view',
            'analytics.view',
            'report.view',
            'report.export',
            'report.payment',
            'audit.view',
        ];

        foreach ($permissionsList as $pName) {
            $perm = Permission::updateOrCreate(
                ['name' => $pName],
                ['display_name' => ucwords(str_replace('.', ' ', $pName))]
            );
            $roles['ADMIN']->permissions()->syncWithoutDetaching([$perm->id]);
        }

        // Assign specific permissions to roles
        $roles['EDP_OPERASIONAL']->permissions()->sync(
            Permission::whereIn('name', [
                'claim.create', 'claim.view.own', 'claim.update.own_draft', 'claim.submit.own',
                'receipt.create', 'receipt.update.own', 'document.upload.own', 'document.view.own', 'history.view'
            ])->pluck('id')
        );

        $roles['EDP_ADM']->permissions()->sync(
            Permission::whereIn('name', [
                'claim.create', 'claim.view', 'claim.update', 'claim.review', 'claim.request_revision',
                'claim.reject', 'receipt.manage', 'receipt.view', 'document.manage', 'document.view', 'history.view'
            ])->pluck('id')
        );

        $roles['EDP_SUPERVISOR']->permissions()->sync(
            Permission::whereIn('name', [
                'claim.view', 'claim.verify', 'claim.request_revision', 'claim.reject',
                'receipt.view', 'document.view', 'history.view', 'report.view'
            ])->pluck('id')
        );

        $roles['EDP_MANAGER']->permissions()->sync(
            Permission::whereIn('name', [
                'claim.view', 'claim.verify', 'claim.request_revision', 'claim.reject',
                'receipt.view', 'document.view', 'history.view', 'analytics.view', 'report.view', 'report.export'
            ])->pluck('id')
        );

        $roles['FINANCE']->permissions()->sync(
            Permission::whereIn('name', [
                'claim.view', 'claim.finance_verify', 'claim.verify', 'claim.request_revision', 'claim.reject',
                'claim.pay', 'receipt.view', 'document.view', 'document.upload', 'history.view', 'report.view', 'report.payment', 'report.export'
            ])->pluck('id')
        );

        $roles['DBM']->permissions()->sync(
            Permission::whereIn('name', [
                'claim.view', 'claim.approve', 'claim.request_revision', 'claim.reject',
                'receipt.view', 'document.view', 'history.view', 'analytics.view', 'report.view'
            ])->pluck('id')
        );

        $roles['BM']->permissions()->sync(
            Permission::whereIn('name', [
                'claim.view', 'claim.approve', 'claim.request_revision', 'claim.reject',
                'receipt.view', 'document.view', 'history.view', 'analytics.view', 'report.view'
            ])->pluck('id')
        );

        // 2b. PAGE PERMISSIONS
        $this->call(PagePermissionSeeder::class);

        // 3. USERS
        $usersData = [
            ['name' => 'Super Administrator', 'email' => 'admin@indomaret.co.id', 'nik' => 'ADM-001', 'wilayah' => 'Head Office (Pusat)', 'role' => 'ADMIN'],
            ['name' => 'FANDI KURNIANTO', 'email' => 'fandi@indomaret.co.id', 'nik' => '2013208871', 'wilayah' => 'Bantul', 'role' => 'EDP_OPERASIONAL'],
            ['name' => 'AMRI BILLAL NUR FADLI', 'email' => 'amri@indomaret.co.id', 'nik' => '2015175852', 'wilayah' => 'Yogya Kota', 'role' => 'EDP_OPERASIONAL'],
            ['name' => 'MOKHAMAD KHOIRUL ANWAR', 'email' => 'erul@indomaret.co.id', 'nik' => '2013065837', 'wilayah' => 'Banjarnegara', 'role' => 'EDP_OPERASIONAL'],
            ['name' => 'INDRA IRAWAN MUTTANGALIMIN', 'email' => 'indra@indomaret.co.id', 'nik' => '2015253736', 'wilayah' => 'Wonosobo', 'role' => 'EDP_OPERASIONAL'],
            ['name' => 'ROIAN IQBAL', 'email' => 'roian@indomaret.co.id', 'nik' => '2012026049', 'wilayah' => 'Magelang', 'role' => 'EDP_OPERASIONAL'],
            ['name' => 'MAFTUH MUDHOFAR', 'email' => 'dhofar@indomaret.co.id', 'nik' => '2013020133', 'wilayah' => 'Purworejo', 'role' => 'EDP_OPERASIONAL'],
            ['name' => 'RIFKI HERMAWAN SANTOSO', 'email' => 'rifki@indomaret.co.id', 'nik' => '2013108661', 'wilayah' => 'Sokaraja', 'role' => 'EDP_OPERASIONAL'],
            ['name' => 'EKO  HENDRIYANTO', 'email' => 'eko@indomaret.co.id', 'nik' => '2013030469', 'wilayah' => 'Cilacap', 'role' => 'EDP_OPERASIONAL'],
            ['name' => 'ALIN NUR RIZKY', 'email' => 'alin@indomaret.co.id', 'nik' => '2013061254', 'wilayah' => 'Purwokerto', 'role' => 'EDP_OPERASIONAL'],
            ['name' => 'BAGAS RENO NUR RIFAI', 'email' => 'reno@indomaret.co.id', 'nik' => '2013205956', 'wilayah' => 'Kantor', 'role' => 'EDP_OPERASIONAL'],
            ['name' => 'TRI HARYADI', 'email' => 'tri@indomaret.co.id', 'nik' => '2012041605', 'wilayah' => 'Kantor', 'role' => 'EDP_OPERASIONAL'],
            ['name' => 'Falakh Admin EDP', 'email' => 'adm@indomaret.co.id', 'nik' => 'EDP-1002', 'wilayah' => 'kantor', 'role' => 'EDP_ADM'],
            ['name' => 'Arwan', 'email' => 'supervisor@indomaret.co.id', 'nik' => 'SPV-2001', 'wilayah' => 'kantor', 'role' => 'EDP_SUPERVISOR'],
            ['name' => 'Likin', 'email' => 'manager@indomaret.co.id', 'nik' => 'MGR-3001', 'wilayah' => 'Kantor', 'role' => 'EDP_MANAGER'],
            ['name' => 'Rieke', 'email' => 'finance@indomaret.co.id', 'nik' => 'FIN-4001', 'wilayah' => 'kantor', 'role' => 'FINANCE'],
            ['name' => 'YKL', 'email' => 'dbm@indomaret.co.id', 'nik' => 'DBM-5001', 'wilayah' => 'kantor', 'role' => 'DBM'],
            ['name' => 'TAF', 'email' => 'bm@indomaret.co.id', 'nik' => 'BM-6001', 'wilayah' => 'kantor', 'role' => 'BM'],
        ];

        $users = [];
        $usersByEmail = [];
        foreach ($usersData as $u) {
            $user = User::withTrashed()->where('email', $u['email'])->orWhere('nik', $u['nik'])->first();
            if ($user) {
                if ($user->trashed()) {
                    $user->restore();
                }
                $user->update([
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'nik' => $u['nik'],
                    'wilayah' => $u['wilayah'],
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]);
            } else {
                $user = User::create([
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'nik' => $u['nik'],
                    'wilayah' => $u['wilayah'],
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]);
            }
            $user->roles()->sync([$roles[$u['role']]->id]);
            $users[$u['role']] = $user;
            $usersByEmail[$u['email']] = $user;
        }

        // 4. VEHICLES (assigned explicitly: a vehicle is only claimable by its owner)
        $vehiclesData = [
            ['code' => 'MTR-01', 'name' => 'Honda Beat EDP 01', 'vehicle_type' => VehicleType::MOTOR, 'plate_number' => 'B 3456 EDP', 'assigned_user_id' => $usersByEmail['fandi@indomaret.co.id']->id],
            ['code' => 'MTR-02', 'name' => 'Yamaha NMAX EDP 02', 'vehicle_type' => VehicleType::MOTOR, 'plate_number' => 'B 4567 EDP', 'assigned_user_id' => null],
            ['code' => 'MOB-01', 'name' => 'Toyota Avanza EDP 01', 'vehicle_type' => VehicleType::CAR, 'plate_number' => 'B 1234 EDP', 'assigned_user_id' => $usersByEmail['amri@indomaret.co.id']->id],
            ['code' => 'MOB-02', 'name' => 'Daihatsu Gran Max EDP 02', 'vehicle_type' => VehicleType::CAR, 'plate_number' => 'B 2345 EDP', 'assigned_user_id' => null],
        ];

        $vehicles = [];
        foreach ($vehiclesData as $v) {
            $vehicle = Vehicle::withTrashed()->where('code', $v['code'])->first();
            if ($vehicle) {
                if ($vehicle->trashed()) {
                    $vehicle->restore();
                }
                // Keep owners assigned through Master Kendaraan; re-seeding must not reassign them
                $vehicle->update(Arr::except($v, ['assigned_user_id']));
            } else {
                $vehicle = Vehicle::create($v);
            }
            $vehicles[] = $vehicle;
        }

        // 5. BBM STANDARDS
        BbmStandard::updateOrCreate(
            ['vehicle_type' => VehicleType::MOTOR, 'effective_from' => '2026-01-01'],
            ['standard_km_per_liter' => 40.00, 'is_active' => true]
        );
        BbmStandard::updateOrCreate(
            ['vehicle_type' => VehicleType::CAR, 'effective_from' => '2026-01-01'],
            ['standard_km_per_liter' => 13.00, 'is_active' => true]
        );

        // 6. HEALTH POLICY
        $healthPolicy = HealthPolicy::updateOrCreate(
            ['name' => 'Kebijakan Klaim Kesehatan Tahunan 2026', 'effective_from' => '2026-01-01'],
            ['annual_limit' => 10000000.00, 'is_active' => true]
        );

        // 7. WORKFLOW DEFINITION & STAGES
        $wfDef = WorkflowDefinition::updateOrCreate(
            ['code' => 'REIMBURSEMENT_V1', 'version' => 1],
            ['name' => 'Standard EDP Reimbursement Workflow', 'is_active' => true]
        );

        $stagesData = [
            ['code' => 'DRAFT', 'name' => 'Draft Klaim', 'sequence' => 1, 'stage_type' => 'INITIAL'],
            ['code' => 'SUBMITTED', 'name' => 'Diajukan', 'sequence' => 2, 'stage_type' => 'REVIEW'],
            ['code' => 'EDP_REVIEW', 'name' => 'Review EDP Adm', 'sequence' => 3, 'stage_type' => 'REVIEW'],
            ['code' => 'SUPERVISOR_VERIFICATION', 'name' => 'Verifikasi Supervisor', 'sequence' => 4, 'stage_type' => 'VERIFICATION'],
            ['code' => 'MANAGER_VERIFICATION', 'name' => 'Verifikasi Manager', 'sequence' => 5, 'stage_type' => 'VERIFICATION'],
            ['code' => 'FINANCE_VERIFICATION', 'name' => 'Verifikasi Finance', 'sequence' => 6, 'stage_type' => 'VERIFICATION'],
            ['code' => 'MANAGEMENT_APPROVAL', 'name' => 'Approval Management', 'sequence' => 7, 'stage_type' => 'APPROVAL'],
            ['code' => 'APPROVED', 'name' => 'Disetujui', 'sequence' => 8, 'stage_type' => 'APPROVAL'],
            ['code' => 'PAYMENT_PROCESS', 'name' => 'Proses Pembayaran', 'sequence' => 9, 'stage_type' => 'PAYMENT'],
            ['code' => 'PAID', 'name' => 'Selesai Dibayar', 'sequence' => 10, 'stage_type' => 'COMPLETED'],
            ['code' => 'NEED_REVISION', 'name' => 'Perlu Revisi', 'sequence' => 11, 'stage_type' => 'REVIEW'],
            ['code' => 'REJECTED', 'name' => 'Ditolak', 'sequence' => 12, 'stage_type' => 'TERMINAL'],
            ['code' => 'CANCELLED', 'name' => 'Dibatalkan', 'sequence' => 13, 'stage_type' => 'TERMINAL'],
        ];

        $stages = [];
        foreach ($stagesData as $s) {
            $stages[$s['code']] = WorkflowStage::updateOrCreate(
                ['workflow_definition_id' => $wfDef->id, 'code' => $s['code']],
                $s
            );
        }

        // Transitions
        $transitions = [
            ['stage' => 'DRAFT', 'action' => 'SUBMIT', 'from' => 'DRAFT', 'to' => 'SUBMITTED', 'perm' => 'claim.submit'],
            ['stage' => 'NEED_REVISION', 'action' => 'RESUBMIT', 'from' => 'NEED_REVISION', 'to' => 'SUBMITTED', 'perm' => 'claim.submit'],
            ['stage' => 'SUBMITTED', 'action' => 'START_REVIEW', 'from' => 'SUBMITTED', 'to' => 'EDP_REVIEW', 'perm' => 'claim.review'],
            ['stage' => 'EDP_REVIEW', 'action' => 'FORWARD', 'from' => 'EDP_REVIEW', 'to' => 'SUPERVISOR_VERIFICATION', 'perm' => 'claim.review'],
            ['stage' => 'EDP_REVIEW', 'action' => 'REQUEST_REVISION', 'from' => 'EDP_REVIEW', 'to' => 'NEED_REVISION', 'perm' => 'claim.request_revision'],
            ['stage' => 'EDP_REVIEW', 'action' => 'REJECT', 'from' => 'EDP_REVIEW', 'to' => 'REJECTED', 'perm' => 'claim.reject'],

            ['stage' => 'SUPERVISOR_VERIFICATION', 'action' => 'VERIFY', 'from' => 'SUPERVISOR_VERIFICATION', 'to' => 'MANAGER_VERIFICATION', 'perm' => 'claim.verify'],
            ['stage' => 'SUPERVISOR_VERIFICATION', 'action' => 'REQUEST_REVISION', 'from' => 'SUPERVISOR_VERIFICATION', 'to' => 'NEED_REVISION', 'perm' => 'claim.request_revision'],
            ['stage' => 'SUPERVISOR_VERIFICATION', 'action' => 'REJECT', 'from' => 'SUPERVISOR_VERIFICATION', 'to' => 'REJECTED', 'perm' => 'claim.reject'],

            ['stage' => 'MANAGER_VERIFICATION', 'action' => 'VERIFY', 'from' => 'MANAGER_VERIFICATION', 'to' => 'FINANCE_VERIFICATION', 'perm' => 'claim.verify'],
            ['stage' => 'MANAGER_VERIFICATION', 'action' => 'REQUEST_REVISION', 'from' => 'MANAGER_VERIFICATION', 'to' => 'NEED_REVISION', 'perm' => 'claim.request_revision'],
            ['stage' => 'MANAGER_VERIFICATION', 'action' => 'REJECT', 'from' => 'MANAGER_VERIFICATION', 'to' => 'REJECTED', 'perm' => 'claim.reject'],

            ['stage' => 'FINANCE_VERIFICATION', 'action' => 'VERIFY', 'from' => 'FINANCE_VERIFICATION', 'to' => 'MANAGEMENT_APPROVAL', 'perm' => 'claim.finance_verify'],
            ['stage' => 'FINANCE_VERIFICATION', 'action' => 'REQUEST_REVISION', 'from' => 'FINANCE_VERIFICATION', 'to' => 'NEED_REVISION', 'perm' => 'claim.request_revision'],
            ['stage' => 'FINANCE_VERIFICATION', 'action' => 'REJECT', 'from' => 'FINANCE_VERIFICATION', 'to' => 'REJECTED', 'perm' => 'claim.reject'],

            ['stage' => 'MANAGEMENT_APPROVAL', 'action' => 'APPROVE', 'from' => 'MANAGEMENT_APPROVAL', 'to' => 'APPROVED', 'perm' => 'claim.approve'],
            ['stage' => 'MANAGEMENT_APPROVAL', 'action' => 'REQUEST_REVISION', 'from' => 'MANAGEMENT_APPROVAL', 'to' => 'NEED_REVISION', 'perm' => 'claim.request_revision'],
            ['stage' => 'MANAGEMENT_APPROVAL', 'action' => 'REJECT', 'from' => 'MANAGEMENT_APPROVAL', 'to' => 'REJECTED', 'perm' => 'claim.reject'],

            ['stage' => 'APPROVED', 'action' => 'PROCESS_PAYMENT', 'from' => 'APPROVED', 'to' => 'PAYMENT_PROCESS', 'perm' => 'claim.pay'],
            ['stage' => 'PAYMENT_PROCESS', 'action' => 'COMPLETE_PAYMENT', 'from' => 'PAYMENT_PROCESS', 'to' => 'PAID', 'perm' => 'claim.pay'],
            ['stage' => 'DRAFT', 'action' => 'CANCEL', 'from' => 'DRAFT', 'to' => 'CANCELLED', 'perm' => 'claim.update'],
        ];

        foreach ($transitions as $t) {
            WorkflowTransition::updateOrCreate(
                [
                    'workflow_stage_id' => $stages[$t['stage']]->id,
                    'action' => $t['action'],
                    'from_state' => $t['from'],
                    'to_state' => $t['to'],
                ],
                ['required_permission' => $t['perm']]
            );
        }

        // 8. APPROVAL POLICY (ANY_OF: DBM OR BM)
        $approvalPolicy = ApprovalPolicy::updateOrCreate(
            ['workflow_stage_id' => $stages['MANAGEMENT_APPROVAL']->id, 'name' => 'Management Approval (DBM or BM)'],
            [
                'version' => 1,
                'approval_rule' => ApprovalRule::ANY_OF,
                'minimum_approvals' => 1,
                'priority' => 10,
                'effective_from' => '2026-01-01',
                'is_active' => true,
            ]
        );
        $approvalPolicy->roles()->sync([$roles['DBM']->id, $roles['BM']->id]);

        // 9. SLA POLICIES
        foreach (['EDP_REVIEW', 'SUPERVISOR_VERIFICATION', 'MANAGER_VERIFICATION', 'FINANCE_VERIFICATION', 'MANAGEMENT_APPROVAL', 'PAYMENT_PROCESS'] as $stageCode) {
            SlaPolicy::updateOrCreate(
                ['workflow_stage_id' => $stages[$stageCode]->id],
                [
                    'name' => "SLA Stage {$stageCode}",
                    'duration_minutes' => 1440, // 24 hours
                    'calendar_type' => 'WORKING_DAYS',
                    'effective_from' => '2026-01-01',
                    'is_active' => true,
                ]
            );
        }

        // 10. SPBU LOCATIONS (Registered Pertamina stations for GPS cross-check)
        $spbuData = [
            ['code' => '44.551.01', 'name' => 'SPBU Pertamina 44.551.01 Bantul', 'wilayah' => 'Bantul', 'address' => 'Jl. Parangtritis KM 7, Bantul', 'latitude' => -7.856200, 'longitude' => 110.354900, 'radius_meters' => 500],
            ['code' => '44.552.04', 'name' => 'SPBU Pertamina 44.552.04 Yogya Kota', 'wilayah' => 'Yogya Kota', 'address' => 'Jl. Laksda Adisucipto, Yogyakarta', 'latitude' => -7.782900, 'longitude' => 110.391100, 'radius_meters' => 500],
            ['code' => '44.561.02', 'name' => 'SPBU Pertamina 44.561.02 Magelang', 'wilayah' => 'Magelang', 'address' => 'Jl. Soekarno Hatta, Magelang', 'latitude' => -7.479700, 'longitude' => 110.217700, 'radius_meters' => 500],
            ['code' => '44.531.05', 'name' => 'SPBU Pertamina 44.531.05 Purwokerto', 'wilayah' => 'Purwokerto', 'address' => 'Jl. Jenderal Sudirman, Purwokerto', 'latitude' => -7.424300, 'longitude' => 109.239600, 'radius_meters' => 500],
            ['code' => '44.532.03', 'name' => 'SPBU Pertamina 44.532.03 Cilacap', 'wilayah' => 'Cilacap', 'address' => 'Jl. Gatot Subroto, Cilacap', 'latitude' => -7.716500, 'longitude' => 109.015900, 'radius_meters' => 500],
            ['code' => '44.563.01', 'name' => 'SPBU Pertamina 44.563.01 Wonosobo', 'wilayah' => 'Wonosobo', 'address' => 'Jl. Dieng KM 2, Wonosobo', 'latitude' => -7.361400, 'longitude' => 109.900600, 'radius_meters' => 500],
            ['code' => '44.541.02', 'name' => 'SPBU Pertamina 44.541.02 Purworejo', 'wilayah' => 'Purworejo', 'address' => 'Jl. Jenderal Ahmad Yani, Purworejo', 'latitude' => -7.712800, 'longitude' => 110.008600, 'radius_meters' => 500],
        ];

        foreach ($spbuData as $spbu) {
            SpbuLocation::updateOrCreate(['code' => $spbu['code']], array_merge($spbu, ['is_active' => true]));
        }
    }
}

