<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    private function query(Request $request)
    {
        $data = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'status' => 'nullable|in:pending,approved,rejected',
        ]);
        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to = $data['to'] ?? now()->endOfMonth()->toDateString();

        $q = Booking::with(['vehicle.region', 'driver', 'approvals.approver'])
            ->whereBetween('start_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('start_at');

        return [$q, $from, $to];
    }

    public function index(Request $request)
    {
        [$q, $from, $to] = $this->query($request);

        return view('reports.index', ['bookings' => $q->get(), 'from' => $from, 'to' => $to]);
    }

    public function export(Request $request)
    {
        [$q, $from, $to] = $this->query($request);
        $sheet = ($book = new Spreadsheet)->getActiveSheet()->setTitle('Laporan');

        $sheet->fromArray([["Laporan Pemesanan Kendaraan $from s/d $to"]]);
        $head = ['No', 'Kode', 'Pegawai', 'Kendaraan', 'Plat', 'Jenis', 'Kepemilikan', 'Region', 'Driver', 'Tujuan', 'Keperluan', 'Mulai', 'Selesai', 'Jarak (km)', 'BBM (L)', 'Status', 'Persetujuan'];
        $rows = [$head];
        foreach ($q->get() as $i => $b) {
            $rows[] = [
                $i + 1, $b->code, $b->employee_name, $b->vehicle->name, $b->vehicle->plate_number,
                Vehicle::TYPES[$b->vehicle->type], Vehicle::OWNERSHIPS[$b->vehicle->ownership], $b->vehicle->region->name,
                $b->driver->name, $b->destination, $b->purpose,
                $b->start_at->format('Y-m-d H:i'), $b->end_at->format('Y-m-d H:i'),
                $b->distance_km, $b->fuel_liters, Booking::STATUSES[$b->status],
                $b->approvals->map(fn ($a) => "L{$a->level} {$a->approver->name}: ".Booking::STATUSES[$a->status])->implode('; '),
            ];
        }
        $sheet->fromArray($rows, null, 'A3');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A3:Q3')->getFont()->setBold(true);
        $sheet->setAutoFilter('A3:Q'.(count($rows) + 2));
        foreach (range('A', 'Q') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        ActivityLog::record('report_exported', "Export laporan $from s/d $to (".(count($rows) - 1).' baris)');

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'),
            "laporan-pemesanan-$from-$to.xlsx",
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
