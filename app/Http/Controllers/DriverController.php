<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\Region;
use Illuminate\Http\Request;

class DriverController extends Controller
{
    public function index(Request $request)
    {
        $drivers = Driver::with('region')
            ->withCount(['bookings' => fn ($q) => $q->where('status', 'approved')])
            ->withMin(['bookings as next_trip_at' => fn ($q) => $q->where('status', '!=', 'rejected')->where('start_at', '>=', now())], 'start_at')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%$s%"))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('drivers.index', compact('drivers'));
    }

    public function create()
    {
        return view('drivers.form', ['driver' => new Driver, 'regions' => Region::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $driver = Driver::create($this->validated($request));
        ActivityLog::record('driver_created', "Menambah driver {$driver->name}");

        return redirect()->route('drivers.index')->with('success', 'Driver berhasil ditambahkan.');
    }

    public function edit(Driver $driver)
    {
        return view('drivers.form', ['driver' => $driver, 'regions' => Region::orderBy('name')->get()]);
    }

    public function update(Request $request, Driver $driver)
    {
        $driver->update($this->validated($request));
        ActivityLog::record('driver_updated', "Mengubah data driver {$driver->name}");

        return redirect()->route('drivers.index')->with('success', 'Data driver diperbarui.');
    }

    public function destroy(Driver $driver)
    {
        if ($driver->bookings()->exists()) {
            return back()->with('error', 'Driver tidak bisa dihapus karena sudah memiliki riwayat pemesanan.');
        }
        $driver->delete();
        ActivityLog::record('driver_deleted', "Menghapus driver {$driver->name}");

        return redirect()->route('drivers.index')->with('success', 'Driver dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'region_id' => 'required|exists:regions,id',
        ], [], ['name' => 'nama', 'phone' => 'telepon', 'region_id' => 'region']);
    }
}
