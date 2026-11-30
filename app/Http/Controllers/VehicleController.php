<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Region;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $approved = fn ($q) => $q->where('status', 'approved');
        $vehicles = Vehicle::with('region')
            ->withCount(['bookings' => $approved])
            ->withSum(['bookings' => $approved], 'fuel_liters')
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->ownership, fn ($q, $v) => $q->where('ownership', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('plate_number', 'like', "%$s%")->orWhere('name', 'like', "%$s%")))
            ->orderBy('plate_number')->paginate(15)->withQueryString();

        return view('vehicles.index', compact('vehicles'));
    }

    public function create()
    {
        return view('vehicles.form', ['vehicle' => new Vehicle, 'regions' => Region::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $vehicle = Vehicle::create($this->validated($request));
        ActivityLog::record('vehicle_created', "Menambah kendaraan {$vehicle->label()}");

        return redirect()->route('vehicles.show', $vehicle)->with('success', 'Kendaraan berhasil ditambahkan.');
    }

    public function show(Vehicle $vehicle)
    {
        $vehicle->load(['region', 'services.creator']);
        $approved = $vehicle->bookings()->where('status', 'approved');

        // Pemakaian & BBM 12 bulan terakhir. Grouping di PHP agar portable (MySQL/SQLite).
        $monthly = [];
        for ($m = 11; $m >= 0; $m--) {
            $monthly[now()->startOfMonth()->subMonths($m)->format('Y-m')] = ['trips' => 0, 'fuel' => 0.0];
        }
        foreach ((clone $approved)->where('start_at', '>=', now()->startOfMonth()->subMonths(11))->get(['start_at', 'fuel_liters']) as $b) {
            if (isset($monthly[$key = $b->start_at->format('Y-m')])) {
                $monthly[$key]['trips']++;
                $monthly[$key]['fuel'] += (float) $b->fuel_liters;
            }
        }

        $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return view('vehicles.show', [
            'vehicle' => $vehicle,
            'monthly' => $monthly,
            'chartLabels' => array_map(fn ($k) => $bulan[(int) substr($k, 5) - 1].' '.substr($k, 2, 2), array_keys($monthly)),
            'stats' => [
                'trips' => (clone $approved)->count(),
                'km' => (clone $approved)->sum('distance_km'),
                'fuel' => (clone $approved)->sum('fuel_liters'),
                'last_used' => (clone $approved)->where('start_at', '<=', now())->max('start_at'),
            ],
            'bookings' => $vehicle->bookings()->with('driver')->latest('start_at')->paginate(10),
        ]);
    }

    public function edit(Vehicle $vehicle)
    {
        return view('vehicles.form', ['vehicle' => $vehicle, 'regions' => Region::orderBy('name')->get()]);
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $vehicle->update($this->validated($request, $vehicle));
        ActivityLog::record('vehicle_updated', "Mengubah data kendaraan {$vehicle->label()}");

        return redirect()->route('vehicles.show', $vehicle)->with('success', 'Data kendaraan diperbarui.');
    }

    public function destroy(Vehicle $vehicle)
    {
        if ($vehicle->bookings()->exists()) {
            return back()->with('error', 'Kendaraan tidak bisa dihapus karena sudah memiliki riwayat pemesanan.');
        }
        $vehicle->delete();
        ActivityLog::record('vehicle_deleted', "Menghapus kendaraan {$vehicle->label()}");

        return redirect()->route('vehicles.index')->with('success', 'Kendaraan dihapus.');
    }

    public function storeService(Request $request, Vehicle $vehicle)
    {
        $data = $request->validate([
            'serviced_at' => 'required|date|before_or_equal:today',
            'description' => 'required|string|max:255',
            'cost' => 'nullable|integer|min:0',
            'next_service_at' => 'required|date|after:serviced_at',
        ]);

        DB::transaction(function () use ($vehicle, $data, $request) {
            $vehicle->services()->create($data + ['created_by' => $request->user()->id]);
            // Service lama yang dicatat belakangan tidak menimpa jadwal terbaru.
            if (! $vehicle->last_service_at || $vehicle->last_service_at->lte($data['serviced_at'])) {
                $vehicle->update(['last_service_at' => $data['serviced_at'], 'next_service_at' => $data['next_service_at']]);
            }
        });

        ActivityLog::record('vehicle_serviced', "Service {$vehicle->label()} tgl {$data['serviced_at']}, berikutnya {$data['next_service_at']}");

        return back()->with('success', 'Riwayat service dicatat.');
    }

    private function validated(Request $request, ?Vehicle $vehicle = null): array
    {
        // Normalisasi sebelum validasi agar cek unik tidak lolos karena beda huruf besar/kecil.
        $request->merge(['plate_number' => strtoupper(preg_replace('/\s+/', ' ', trim((string) $request->plate_number)))]);
        $data = $request->validate([
            'plate_number' => ['required', 'string', 'max:20', Rule::unique('vehicles')->ignore($vehicle)],
            'name' => 'required|string|max:100',
            'type' => ['required', Rule::in(array_keys(Vehicle::TYPES))],
            'ownership' => ['required', Rule::in(array_keys(Vehicle::OWNERSHIPS))],
            'rental_company' => 'nullable|required_if:ownership,sewa|string|max:100',
            'region_id' => 'required|exists:regions,id',
            'fuel_ratio' => 'required|numeric|min:0.1|max:99',
            'last_service_at' => 'nullable|date|before_or_equal:today',
            'next_service_at' => 'nullable|date'.($request->filled('last_service_at') ? '|after:last_service_at' : ''),
        ], [], [
            'plate_number' => 'plat nomor', 'name' => 'nama', 'type' => 'jenis', 'ownership' => 'kepemilikan',
            'rental_company' => 'perusahaan rental', 'region_id' => 'region', 'fuel_ratio' => 'rasio BBM',
            'last_service_at' => 'service terakhir', 'next_service_at' => 'service berikutnya',
        ]);
        if ($data['ownership'] === 'milik') {
            $data['rental_company'] = null;
        }

        return $data;
    }
}
