<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    public const TYPES = ['angkutan_orang' => 'Angkutan Orang', 'angkutan_barang' => 'Angkutan Barang'];

    public const OWNERSHIPS = ['milik' => 'Milik Perusahaan', 'sewa' => 'Sewa'];

    protected $guarded = ['id'];

    protected $casts = ['last_service_at' => 'date', 'next_service_at' => 'date'];

    public function region()
    {
        return $this->belongsTo(Region::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function services()
    {
        return $this->hasMany(VehicleService::class)->latest('serviced_at')->latest('id');
    }

    /** Jadwal service jatuh tempo sebelum tanggal tertentu (default: hari ini). */
    public function isServiceOverdue($at = null): bool
    {
        return $this->next_service_at !== null && $this->next_service_at->lt(($at ? now()->parse($at) : now())->startOfDay());
    }

    /** Jadwal service jatuh tempo dalam 14 hari ke depan (atau sudah lewat). */
    public function isServiceDueSoon(): bool
    {
        return $this->next_service_at !== null && $this->next_service_at->lte(now()->addDays(14));
    }

    public function label(): string
    {
        return "{$this->plate_number} · {$this->name}";
    }
}
