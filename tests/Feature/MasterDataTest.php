<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function user(string $email): User
    {
        return User::where('email', "$email@nikel.test")->first();
    }

    public function test_vehicle_past_service_date_cannot_be_booked_until_serviced(): void
    {
        $vehicle = Vehicle::find(1); // seed: lewat jadwal service
        $this->assertTrue($vehicle->isServiceOverdue());

        $payload = [
            'employee_name' => 'Pegawai B', 'purpose' => 'Kunjungan', 'destination' => 'Tambang Kolaka',
            'vehicle_id' => $vehicle->id, 'driver_id' => 5,
            'start_at' => now()->addDays(10)->format('Y-m-d 08:00'), 'end_at' => now()->addDays(10)->format('Y-m-d 12:00'),
            'approvers' => [$this->user('spv')->id, $this->user('manager')->id],
        ];

        $this->actingAs($this->user('admin'));
        $this->get('/bookings/create')->assertOk()->assertSee('lewat jadwal service');
        $this->post('/bookings', $payload)->assertSessionHasErrors('vehicle_id');
        $this->assertDatabaseHas('activity_logs', ['action' => 'booking_service_due']);

        $this->post("/vehicles/{$vehicle->id}/services", [
            'serviced_at' => now()->toDateString(), 'next_service_at' => now()->addMonths(3)->toDateString(),
            'description' => 'Ganti oli', 'cost' => 500000,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($vehicle->fresh()->isServiceOverdue());
        $this->assertSame(3, $vehicle->services()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'vehicle_serviced']);

        $this->post('/bookings', $payload)->assertSessionHasNoErrors()->assertRedirect();

        // service lama yang dicatat belakangan tidak menimpa jadwal terbaru
        $this->post("/vehicles/{$vehicle->id}/services", [
            'serviced_at' => now()->subYear()->toDateString(), 'next_service_at' => now()->subMonths(9)->toDateString(), 'description' => 'Arsip',
        ]);
        $this->assertSame(now()->addMonths(3)->toDateString(), $vehicle->fresh()->next_service_at->toDateString());
    }

    public function test_admin_manages_vehicles_and_drivers(): void
    {
        $this->actingAs($this->user('admin'));

        $base = ['plate_number' => 'dd 9999 xx', 'name' => 'Toyota Fortuner', 'type' => 'angkutan_orang', 'ownership' => 'sewa', 'region_id' => 1, 'fuel_ratio' => 10];
        $this->post('/vehicles', $base)->assertSessionHasErrors(['rental_company' => 'Perusahaan rental wajib diisi jika kepemilikan adalah Sewa.']);
        $this->post('/vehicles', $base + ['rental_company' => 'PT Rental Baru'])->assertRedirect();
        $vehicle = Vehicle::where('plate_number', 'DD 9999 XX')->firstOrFail();
        $this->post('/vehicles', $base + ['rental_company' => 'X'])->assertSessionHasErrors('plate_number'); // plat unik

        $this->put("/vehicles/{$vehicle->id}", ['ownership' => 'milik', 'rental_company' => 'PT Rental Baru'] + $base)->assertRedirect();
        $this->assertNull($vehicle->fresh()->rental_company);

        $this->delete('/vehicles/1')->assertSessionHas('error'); // punya riwayat pemesanan
        $this->assertModelExists(Vehicle::find(1));
        $this->delete("/vehicles/{$vehicle->id}")->assertRedirect('/vehicles');
        $this->assertModelMissing($vehicle);

        $this->post('/drivers', ['name' => 'Bambang', 'phone' => '0813', 'region_id' => 2])->assertRedirect('/drivers');
        $driver = Driver::where('name', 'Bambang')->firstOrFail();
        $this->put("/drivers/{$driver->id}", ['name' => 'Bambang S', 'region_id' => 3])->assertRedirect('/drivers');
        $this->assertSame('Bambang S', $driver->fresh()->name);
        $this->delete('/drivers/1')->assertSessionHas('error');
        $this->delete("/drivers/{$driver->id}")->assertRedirect('/drivers');
        $this->assertModelMissing($driver);

        foreach (['vehicle_created', 'vehicle_updated', 'vehicle_deleted', 'driver_created', 'driver_updated', 'driver_deleted'] as $action) {
            $this->assertDatabaseHas('activity_logs', ['action' => $action]);
        }
        foreach (['/vehicles', '/vehicles/create', '/vehicles/1', '/vehicles/1/edit', '/drivers', '/drivers/create', '/drivers/1/edit', '/vehicles?type=angkutan_barang&ownership=sewa&q=DT'] as $p) {
            $this->get($p)->assertOk();
        }

        $this->actingAs($this->user('spv'));
        foreach (['/vehicles', '/vehicles/1', '/drivers'] as $p) {
            $this->get($p)->assertForbidden();
        }
    }
}
