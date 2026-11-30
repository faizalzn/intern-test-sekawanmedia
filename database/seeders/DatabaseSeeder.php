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

        // Riwayat service: service sebelumnya (3 bulan sebelum terakhir) dan service terakhir.
        // Kendaraan pertama sengaja lewat jadwal service untuk demo aturan blokir pemesanan.
        foreach ($vehicles as $v) {
            $prev = $v->last_service_at->copy()->subMonths(3);
            $v->services()->create(['serviced_at' => $prev, 'description' => 'Service berkala: ganti oli & filter', 'cost' => 850000, 'next_service_at' => $v->last_service_at, 'created_by' => $admin->id]);
            $v->services()->create(['serviced_at' => $v->last_service_at, 'description' => 'Service berkala: ganti oli, cek rem & ban', 'cost' => 1250000, 'next_service_at' => $v->next_service_at, 'created_by' => $admin->id]);
        }

        $drivers = collect(['Joko', 'Rudi', 'Agus', 'Dedi', 'Hendra'])
            ->map(fn ($n, $i) => Driver::create(['name' => $n, 'phone' => '0812000000'.$i, 'region_id' => $regions[$i + 1]->id]));

        $makeBooking = function (string $code, Vehicle $v, Driver $d, $start, string $status) use ($admin, $regions) {
            $km = rand(20, 300);

            return Booking::create([
                'code' => $code, 'vehicle_id' => $v->id, 'driver_id' => $d->id,
                'created_by' => $admin->id, 'employee_name' => fake()->name(), 'purpose' => 'Operasional tambang',
                'destination' => $regions->random()->name, 'start_at' => $start, 'end_at' => $start->copy()->addHours(rand(2, 10)),
                'status' => $status, 'distance_km' => $km, 'fuel_liters' => round($km / $v->fuel_ratio, 2),
            ]);
        };

        // Riwayat 12 bulan terakhir (5 per bulan) agar grafik dashboard terisi kapan pun seeder dijalankan.
        // Setiap pemesanan ke-7 ditolak (bergantian di level 1 / level 2), sisanya disetujui.
        $no = 0;
        for ($m = 11; $m >= 0; $m--) {
            $month = now()->startOfMonth()->subMonths($m);
            $lastDay = $m === 0 ? now()->day : $month->daysInMonth;
            for ($k = 0; $k < 5; $k++) {
                $no++;
                $start = $month->copy()->addDays(rand(0, $lastDay - 1))->setTime(rand(6, 14), 0);
                $rejectAt = $no % 7 === 0 ? $no % 2 + 1 : null;
                $b = $makeBooking(sprintf('BK-SEED-%03d', $no), $vehicles->random(), $drivers->random(), $start, $rejectAt ? 'rejected' : 'approved');
                foreach ([1, 2] as $lvl) {
                    $status = match (true) {
                        $rejectAt === $lvl => 'rejected',
                        $rejectAt !== null && $lvl > $rejectAt => 'pending',
                        default => 'approved',
                    };
                    $b->approvals()->create([
                        'approver_id' => $approvers[$lvl - 1]->id, 'level' => $lvl, 'status' => $status,
                        'note' => $status === 'rejected' ? 'Kendaraan dialihkan untuk keperluan prioritas' : null,
                        'acted_at' => $status === 'pending' ? null : $start,
                    ]);
                }
            }
        }

        // Pemesanan mendatang yang masih menunggu, supaya tiap approver langsung punya tugas saat demo.
        // [index approver per level, jumlah level yang sudah menyetujui]
        $pending = [
            [[0, 1], 0],    // giliran Supervisor
            [[0, 1], 1],    // giliran Manager
            [[0, 1, 2], 2], // giliran General Manager
            [[0, 1, 2], 0], // giliran Supervisor (3 level)
        ];
        foreach ($pending as $i => [$levels, $done]) {
            $b = $makeBooking(sprintf('BK-SEED-P%02d', $i + 1), $vehicles[$i + 1], $drivers[$i], now()->addDays($i + 1)->setTime(8, 0), 'pending');
            foreach ($levels as $lvl => $a) {
                $b->approvals()->create([
                    'approver_id' => $approvers[$a]->id, 'level' => $lvl + 1,
                    'status' => $lvl < $done ? 'approved' : 'pending', 'acted_at' => $lvl < $done ? now() : null,
                ]);
            }
        }
    }
}
