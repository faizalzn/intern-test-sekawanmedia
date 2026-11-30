<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\Region;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $regions = collect([
            ['Kantor Pusat Jakarta', 'pusat'], ['Kantor Cabang Kendari', 'cabang'],
            ['Tambang Morowali', 'tambang'], ['Tambang Konawe', 'tambang'], ['Tambang Kolaka', 'tambang'],
            ['Tambang Pomalaa', 'tambang'], ['Tambang Halmahera', 'tambang'], ['Tambang Sorowako', 'tambang'],
        ])->map(fn ($r) => Region::create(['name' => $r[0], 'type' => $r[1]]));

        $admin = User::create(['name' => 'Admin Pool', 'email' => 'admin@nikel.test', 'password' => 'password', 'role' => 'admin', 'position' => 'Pengelola Pool', 'region_id' => $regions[0]->id]);
        $approvers = collect([
            ['Budi Santoso', 'spv@nikel.test', 'Supervisor (Level 1)'],
            ['Siti Rahma', 'manager@nikel.test', 'Manager (Level 2)'],
            ['Andi Wijaya', 'gm@nikel.test', 'General Manager (Level 3)'],
        ])->map(fn ($a) => User::create(['name' => $a[0], 'email' => $a[1], 'password' => 'password', 'role' => 'approver', 'position' => $a[2], 'region_id' => $regions[0]->id]));

        $vehicles = collect([
            ['B 1234 NK', 'Toyota Hiace', 'angkutan_orang', 'milik', null, 9],
            ['B 2345 NK', 'Toyota Innova', 'angkutan_orang', 'milik', null, 11],
            ['DT 1111 AB', 'Mitsubishi L300', 'angkutan_barang', 'milik', null, 8],
            ['DT 2222 AB', 'Hino Dutro', 'angkutan_barang', 'sewa', 'PT Sewa Jaya', 6],
            ['DN 3333 CD', 'Toyota Hilux', 'angkutan_barang', 'sewa', 'CV Rental Sulawesi', 10],
            ['DN 4444 CD', 'Isuzu Elf', 'angkutan_orang', 'sewa', 'PT Sewa Jaya', 8],
        ])->map(fn ($v, $i) => Vehicle::create([
            'plate_number' => $v[0], 'name' => $v[1], 'type' => $v[2], 'ownership' => $v[3], 'rental_company' => $v[4],
            'fuel_ratio' => $v[5], 'region_id' => $regions[$i + 1]->id,
            'last_service_at' => now()->subMonths(2)->addDays($i * 5), 'next_service_at' => now()->addDays($i * 7 - 3),
        ]));

        $drivers = collect(['Joko', 'Rudi', 'Agus', 'Dedi', 'Hendra'])
            ->map(fn ($n, $i) => Driver::create(['name' => $n, 'phone' => '0812000000'.$i, 'region_id' => $regions[$i + 1]->id]));

        // Riwayat dummy 12 bulan agar grafik dashboard terisi.
        for ($i = 0; $i < 60; $i++) {
            $start = now()->startOfYear()->addDays(rand(0, now()->dayOfYear - 2))->setTime(rand(6, 14), 0);
            $v = $vehicles->random();
            $km = rand(20, 300);
            $b = Booking::create([
                'code' => sprintf('BK-SEED-%03d', $i + 1), 'vehicle_id' => $v->id, 'driver_id' => $drivers->random()->id,
                'created_by' => $admin->id, 'employee_name' => fake()->name(), 'purpose' => 'Operasional tambang',
                'destination' => $regions->random()->name, 'start_at' => $start, 'end_at' => $start->copy()->addHours(rand(2, 10)),
                'status' => 'approved', 'distance_km' => $km, 'fuel_liters' => round($km / $v->fuel_ratio, 2),
            ]);
            foreach ([0, 1] as $lvl) {
                $b->approvals()->create(['approver_id' => $approvers[$lvl]->id, 'level' => $lvl + 1, 'status' => 'approved', 'acted_at' => $start]);
            }
        }
    }
}
