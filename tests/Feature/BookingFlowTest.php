<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_full_booking_flow(): void
    {
        [$admin, $spv, $mgr] = ['admin', 'spv', 'manager'];
        $u = fn ($e) => User::where('email', "$e@nikel.test")->first();
        Vehicle::find(1)->update(['next_service_at' => now()->addYears(2)]); // seed: kendaraan #1 lewat jadwal service

        $payload = [
            'employee_name' => 'Pegawai A', 'purpose' => 'Inspeksi', 'destination' => 'Tambang Konawe',
            'vehicle_id' => 1, 'driver_id' => 1, 'distance_km' => 90,
            'start_at' => now()->addYear()->format('Y-m-d H:i'), 'end_at' => now()->addYear()->addHours(3)->format('Y-m-d H:i'),
        ];

        // approver tidak boleh membuat pemesanan; minimal 2 level
        $this->actingAs($u($spv))->post('/bookings', $payload)->assertForbidden();
        $this->actingAs($u($admin))->post('/bookings', $payload + ['approvers' => [$u($spv)->id]])->assertSessionHasErrors('approvers');

        $this->post('/bookings', $payload + ['approvers' => [$u($spv)->id, $u($mgr)->id]])->assertRedirect();
        $b = Booking::latest('id')->first();
        $this->assertSame('pending', $b->status);
        $this->assertEquals(10, $b->fuel_liters); // 90 km / 9 km/L

        // bentrok jadwal kendaraan
        $this->post('/bookings', $payload + ['approvers' => [$u($spv)->id, $u($mgr)->id]])->assertSessionHasErrors('vehicle_id');
        $this->assertDatabaseHas('activity_logs', ['action' => 'booking_conflict']);

        [$l1, $l2] = $b->approvals;
        // level 2 belum bisa sebelum level 1
        $this->actingAs($u($mgr))->put("/approvals/{$l2->id}", ['decision' => 'approved']);
        $this->assertSame('pending', $l2->fresh()->status);
        // bukan approver-nya
        $this->actingAs($u($mgr))->put("/approvals/{$l1->id}", ['decision' => 'approved'])->assertForbidden();

        $this->actingAs($u($spv))->put("/approvals/{$l1->id}", ['decision' => 'approved']);
        $this->assertSame('pending', $b->fresh()->status);
        $this->actingAs($u($mgr))->put("/approvals/{$l2->id}", ['decision' => 'approved']);
        $this->assertSame('approved', $b->fresh()->status);

        $this->actingAs($u($admin));
        foreach (['/', '/bookings', "/bookings/{$b->id}", '/approvals', '/reports', '/logs', '/bookings/create'] as $p) {
            $this->get($p)->assertOk();
        }
        // UI berbahasa Indonesia: pagination, nama bulan, label status
        $this->get('/bookings')->assertSee('Menampilkan')->assertSee('Berikutnya')->assertDontSee('Showing');
        $this->get('/')->assertSee('"Agt"', false)->assertDontSee('"Aug"', false);

        $res = $this->get('/reports/export?from=2020-01-01&to=2030-12-31')->assertOk()->assertDownload();
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, $res->streamedContent());
        $sheet = IOFactory::load($file)->getActiveSheet()->toArray();
        unlink($file);
        $this->assertSame('Disetujui', $sheet[3][15]); // baris data pertama, kolom Status
        $this->assertContains($sheet[3][5], ['Angkutan Orang', 'Angkutan Barang']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'approval_approved']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'report_exported']);
    }
}
