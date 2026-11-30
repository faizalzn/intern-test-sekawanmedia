<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = Booking::with(['vehicle', 'driver', 'approvals.approver'])
            ->when(! $request->user()->isAdmin(), fn ($q) => $q->whereHas('approvals', fn ($a) => $a->where('approver_id', $request->user()->id)))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('code', 'like', "%$s%")->orWhere('employee_name', 'like', "%$s%")))
            ->latest()->paginate(10)->withQueryString();

        return view('bookings.index', compact('bookings'));
    }

    public function create()
    {
        return view('bookings.create', [
            'vehicles' => Vehicle::with('region')->orderBy('name')->get(),
            'drivers' => Driver::orderBy('name')->get(),
            'approvers' => User::where('role', 'approver')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_name' => 'required|string|max:100',
            'purpose' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'required|exists:drivers,id',
            'start_at' => 'required|date|after_or_equal:today',
            'end_at' => 'required|date|after:start_at',
            'distance_km' => 'nullable|integer|min:0',
            'approvers' => 'required|array|min:2',
            'approvers.*' => 'required|distinct|exists:users,id,role,approver',
        ], [], ['approvers.*' => 'approver', 'approvers' => 'approver']);

        $clash = fn ($col) => Booking::where($col, $data[$col])->where('status', '!=', 'rejected')
            ->where('start_at', '<', $data['end_at'])->where('end_at', '>', $data['start_at'])->exists();
        $vehicle = Vehicle::find($data['vehicle_id']);
        if ($vehicle->isServiceOverdue($data['start_at'])) {
            ActivityLog::record('booking_service_due', "Pemesanan ditolak sistem: {$vehicle->label()} jatuh tempo service {$vehicle->next_service_at->toDateString()} sebelum {$data['start_at']}");

            return back()->withInput()->withErrors(['vehicle_id' => "Kendaraan {$vehicle->plate_number} jatuh tempo service pada {$vehicle->next_service_at->translatedFormat('d M Y')}. Catat service terlebih dahulu di menu Kendaraan."]);
        }

        foreach (['vehicle_id' => 'Kendaraan sudah dipesan', 'driver_id' => 'Driver sudah bertugas'] as $col => $msg) {
            if ($clash($col)) {
                ActivityLog::record('booking_conflict', "Pemesanan ditolak sistem: $msg pada {$data['start_at']} s/d {$data['end_at']} ($col={$data[$col]})");

                return back()->withInput()->withErrors([$col => "$msg pada rentang waktu tersebut."]);
            }
        }

        $booking = DB::transaction(function () use ($data, $request, $vehicle) {
            $booking = Booking::create([
                ...collect($data)->except('approvers')->all(),
                'code' => 'BK-'.now()->format('ymd').'-'.strtoupper(substr(uniqid(), -5)),
                'created_by' => $request->user()->id,
                'fuel_liters' => isset($data['distance_km']) ? round($data['distance_km'] / $vehicle->fuel_ratio, 2) : null,
            ]);
            foreach (array_values($data['approvers']) as $i => $id) {
                $booking->approvals()->create(['approver_id' => $id, 'level' => $i + 1]);
            }

            return $booking;
        });

        ActivityLog::record('booking_created', "Membuat pemesanan {$booking->code} ({$booking->vehicle->plate_number}) dengan ".count($data['approvers']).' level persetujuan');

        return redirect()->route('bookings.show', $booking)->with('success', 'Pemesanan berhasil dibuat.');
    }

    public function show(Request $request, Booking $booking)
    {
        $booking->load(['vehicle.region', 'driver', 'creator', 'approvals.approver']);
        abort_unless($request->user()->isAdmin() || $booking->approvals->contains('approver_id', $request->user()->id), 403);

        return view('bookings.show', compact('booking'));
    }
}
