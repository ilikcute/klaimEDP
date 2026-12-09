<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Populate initial odometer baselines for existing fleet vehicles (without overwriting existing non-zero values). */
    public function up(): void
    {
        $entries = [
            ['user' => 'FANDI KURNIANTO', 'plates' => ['AB6005NN'], 'km' => 27527],
            ['user' => 'BAGAS RENO NUR RIFAI', 'plates' => ['E3296LW'], 'km' => 64712],
            ['user' => 'AMRI BILLAL NUR FADLI', 'plates' => ['AB6849JY'], 'km' => 2366],
            ['user' => 'MOKHAMAD KHOIRUL ANWAR', 'plates' => ['AB3486X'], 'km' => 29536],
            ['user' => 'INDRA IRAWAN MUTTANGALIMIN', 'plates' => ['AB3204EE', 'AB3490X'], 'km' => 24195],
            ['user' => 'ROIAN IQBAL', 'plates' => ['AB3491X'], 'km' => 98724],
            ['user' => 'MAFTUH MUDHOFAR', 'plates' => ['AB3499X'], 'km' => 12968],
            ['user' => 'RIFKI HERMAWAN SANTOSO', 'plates' => ['AB6555NQ'], 'km' => 9253],
            ['user' => 'EKO HENDRIYANTO', 'plates' => ['AB6556NQ'], 'km' => 15661],
            ['user' => 'ALIN NUR RIZKY', 'plates' => ['AB6600NQ'], 'km' => 16659],
        ];

        $normalize = static fn (?string $val): string => preg_replace('/\s+/', ' ', strtoupper(trim((string) $val))) ?? '';
        $stripSpaces = static fn (?string $val): string => preg_replace('/\s+/', '', strtoupper(trim((string) $val))) ?? '';

        $vehicles = DB::table('vehicles')
            ->leftJoin('users', 'vehicles.assigned_user_id', '=', 'users.id')
            ->whereNull('vehicles.deleted_at')
            ->get([
                'vehicles.id',
                'vehicles.plate_number',
                'vehicles.initial_odometer_km',
                'users.name as user_name',
            ]);

        foreach ($entries as $entry) {
            $targetUser = $normalize($entry['user']);
            $targetPlates = array_map($stripSpaces, $entry['plates']);

            $match = $vehicles->first(function ($v) use ($targetPlates, $stripSpaces) {
                return in_array($stripSpaces($v->plate_number), $targetPlates, true);
            }) ?? $vehicles->first(function ($v) use ($targetUser, $normalize) {
                return $v->user_name !== null && $normalize($v->user_name) === $targetUser;
            });

            if ($match && ($match->initial_odometer_km === null || (float) $match->initial_odometer_km <= 0)) {
                DB::table('vehicles')
                    ->where('id', $match->id)
                    ->update([
                        'initial_odometer_km' => $entry['km'],
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Data migration; reverting column drop in prior migration handles schema rollback
    }
};
