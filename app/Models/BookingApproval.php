<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingApproval extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['acted_at' => 'datetime'];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    /** Level ini bisa diproses jika masih pending, booking masih pending, dan semua level sebelumnya sudah approved. */
    public function isActionable(): bool
    {
        return $this->status === 'pending'
            && $this->booking->status === 'pending'
            && ! $this->booking->approvals()->where('level', '<', $this->level)->where('status', '!=', 'approved')->exists();
    }
}
