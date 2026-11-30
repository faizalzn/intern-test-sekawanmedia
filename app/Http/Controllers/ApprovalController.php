<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BookingApproval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApprovalController extends Controller
{
    public function index(Request $request)
    {
        $approvals = BookingApproval::with(['booking.vehicle', 'booking.driver', 'booking.approvals'])
            ->where('approver_id', $request->user()->id)
            ->orderByRaw("status = 'pending' desc")->latest()->paginate(10);

        return view('approvals.index', compact('approvals'));
    }

    public function update(Request $request, BookingApproval $approval)
    {
        abort_unless($approval->approver_id === $request->user()->id, 403);
        $data = $request->validate(['decision' => 'required|in:approved,rejected', 'note' => 'nullable|string|max:255']);

        if (! $approval->isActionable()) {
            return back()->with('error', 'Persetujuan ini belum bisa / sudah tidak bisa diproses.');
        }

        DB::transaction(function () use ($approval, $data) {
            $approval->update(['status' => $data['decision'], 'note' => $data['note'] ?? null, 'acted_at' => now()]);
            $booking = $approval->booking;
            if ($data['decision'] === 'rejected') {
                $booking->update(['status' => 'rejected']);
            } elseif (! $booking->approvals()->where('status', '!=', 'approved')->exists()) {
                $booking->update(['status' => 'approved']);
            }
        });

        $b = $approval->booking->fresh();
        ActivityLog::record("approval_{$data['decision']}", "Level {$approval->level} {$data['decision']} pemesanan {$b->code}; status booking: {$b->status}");

        return back()->with('success', 'Keputusan tersimpan.');
    }
}
