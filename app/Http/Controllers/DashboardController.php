<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $inYear = Booking::whereYear('start_at', $year);
        $approved = (clone $inYear)->where('status', 'approved');

        // Grouping di PHP agar portable (MySQL/SQLite).
        $perMonth = array_fill(1, 12, 0);
        foreach ((clone $approved)->pluck('start_at') as $d) {
            $perMonth[$d->month]++;
        }

        $perVehicle = Vehicle::withCount(['bookings' => fn ($q) => $q->where('status', 'approved')->whereYear('start_at', $year)])
            ->withSum(['bookings' => fn ($q) => $q->where('status', 'approved')->whereYear('start_at', $year)], 'fuel_liters')
            ->orderByDesc('bookings_count')->get();

        return view('dashboard', [
            'year' => $year,
            'perMonth' => array_values($perMonth),
            'monthLabels' => array_map(fn ($m) => Carbon::create($year, $m, 1)->translatedFormat('M'), range(1, 12)),
            'perVehicle' => $perVehicle,
            'stats' => [
                'total' => (clone $inYear)->count(),
                'pending' => (clone $inYear)->where('status', 'pending')->count(),
                'approved' => (clone $approved)->count(),
                'fuel' => (clone $approved)->sum('fuel_liters'),
            ],
            'serviceDue' => Vehicle::whereDate('next_service_at', '<=', now()->addDays(14))->orderBy('next_service_at')->get(),
            'myPending' => BookingApproval::where('approver_id', auth()->id())->where('status', 'pending')
                ->whereHas('booking', fn ($q) => $q->where('status', 'pending'))->count(),
        ]);
    }
}
