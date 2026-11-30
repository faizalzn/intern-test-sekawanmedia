@extends('layout')
@section('title', $booking->code)
@section('content')
<div class="flex flex-wrap items-center gap-3 mb-4">
    <h1 class="text-2xl font-bold">{{ $booking->code }}</h1>@include('partials.status', ['s' => $booking->status])
</div>
<div class="grid lg:grid-cols-3 gap-4">
    <div class="bg-white rounded-xl shadow p-6 lg:col-span-2">
        <dl class="grid sm:grid-cols-2 gap-4 text-sm">
            @foreach([
                'Pegawai' => $booking->employee_name, 'Keperluan' => $booking->purpose, 'Tujuan' => $booking->destination,
                'Kendaraan' => "{$booking->vehicle->name} ({$booking->vehicle->plate_number})",
                'Jenis / Kepemilikan' => \App\Models\Vehicle::TYPES[$booking->vehicle->type].' / '.\App\Models\Vehicle::OWNERSHIPS[$booking->vehicle->ownership].($booking->vehicle->rental_company ? " — {$booking->vehicle->rental_company}" : ''),
                'Region Kendaraan' => $booking->vehicle->region->name, 'Driver' => $booking->driver->name,
                'Waktu' => $booking->start_at->translatedFormat('d M Y H:i').' s/d '.$booking->end_at->translatedFormat('d M Y H:i'),
                'Jarak / Estimasi BBM' => angka($booking->distance_km).' km / '.angka($booking->fuel_liters, 2).' L',
                'Dibuat oleh' => $booking->creator->name.' · '.$booking->created_at->translatedFormat('d M Y H:i'),
            ] as $k => $v)
                <div><dt class="text-slate-500">{{ $k }}</dt><dd class="font-medium">{{ $v }}</dd></div>
            @endforeach
        </dl>
    </div>
    <div class="bg-white rounded-xl shadow p-6">
        <h2 class="font-semibold mb-3">Alur Persetujuan</h2>
        <ol class="relative border-l border-slate-300 ml-2 space-y-4">
            @foreach($booking->approvals as $a)
                <li class="ml-4">
                    <span class="absolute -left-1.5 w-3 h-3 rounded-full {{ ['pending' => 'bg-amber-400', 'approved' => 'bg-emerald-600', 'rejected' => 'bg-red-600'][$a->status] }}"></span>
                    <p class="text-sm font-medium">Level {{ $a->level }} · {{ $a->approver->name }}</p>
                    <p class="text-xs text-slate-500">{{ $a->approver->position }}</p>
                    <div class="mt-1">@include('partials.status', ['s' => $a->status]) <span class="text-xs text-slate-500">{{ $a->acted_at?->translatedFormat('d M Y H:i') }}</span></div>
                    @if($a->note)<p class="text-xs italic mt-1">“{{ $a->note }}”</p>@endif
                    @if($a->approver_id === auth()->id() && $a->isActionable())
                        @include('approvals.form', ['a' => $a])
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</div>
@endsection
