@extends('layout')
@section('title', $vehicle->exists ? 'Ubah Kendaraan' : 'Kendaraan Baru')
@section('content')
<h1 class="text-2xl font-bold mb-4">{{ $vehicle->exists ? 'Ubah Kendaraan '.$vehicle->plate_number : 'Kendaraan Baru' }}</h1>
@include('partials.errors')
<form method="POST" action="{{ $vehicle->exists ? route('vehicles.update', $vehicle) : route('vehicles.store') }}" class="bg-white rounded-xl shadow p-6 grid md:grid-cols-2 gap-4">@csrf
    @if($vehicle->exists) @method('PUT') @endif
    @php($in = 'w-full border rounded px-3 py-2')
    <div><label for="plate_number" class="block text-sm mb-1">Plat Nomor</label><input id="plate_number" name="plate_number" value="{{ old('plate_number', $vehicle->plate_number) }}" required maxlength="20" class="{{ $in }} uppercase"></div>
    <div><label for="name" class="block text-sm mb-1">Nama / Model</label><input id="name" name="name" value="{{ old('name', $vehicle->name) }}" required class="{{ $in }}"></div>
    <div><label for="type" class="block text-sm mb-1">Jenis</label>
        <select id="type" name="type" required class="{{ $in }}">
            @foreach(\App\Models\Vehicle::TYPES as $k => $label)<option value="{{ $k }}" @selected(old('type', $vehicle->type) == $k)>{{ $label }}</option>@endforeach
        </select></div>
    <div><label for="region_id" class="block text-sm mb-1">Region / Lokasi</label>
        <select id="region_id" name="region_id" required class="{{ $in }}"><option value="">— pilih —</option>
            @foreach($regions as $r)<option value="{{ $r->id }}" @selected(old('region_id', $vehicle->region_id) == $r->id)>{{ $r->name }}</option>@endforeach
        </select></div>
    <div><label for="ownership" class="block text-sm mb-1">Kepemilikan</label>
        <select id="ownership" name="ownership" required class="{{ $in }}">
            @foreach(\App\Models\Vehicle::OWNERSHIPS as $k => $label)<option value="{{ $k }}" @selected(old('ownership', $vehicle->ownership) == $k)>{{ $label }}</option>@endforeach
        </select></div>
    <div id="rental_box"><label for="rental_company" class="block text-sm mb-1">Perusahaan Rental</label><input id="rental_company" name="rental_company" value="{{ old('rental_company', $vehicle->rental_company) }}" class="{{ $in }}"></div>
    <div><label for="fuel_ratio" class="block text-sm mb-1">Rasio BBM (km/L)</label><input id="fuel_ratio" type="number" step="0.01" min="0.1" name="fuel_ratio" value="{{ old('fuel_ratio', $vehicle->fuel_ratio) }}" required class="{{ $in }}"></div>
    <div class="hidden md:block"></div>
    <div><label for="last_service_at" class="block text-sm mb-1">Service Terakhir</label><input id="last_service_at" type="date" name="last_service_at" value="{{ old('last_service_at', $vehicle->last_service_at?->toDateString()) }}" max="{{ now()->toDateString() }}" class="{{ $in }}"></div>
    <div><label for="next_service_at" class="block text-sm mb-1">Jadwal Service Berikutnya</label><input id="next_service_at" type="date" name="next_service_at" value="{{ old('next_service_at', $vehicle->next_service_at?->toDateString()) }}" class="{{ $in }}"></div>
    <div class="md:col-span-2 flex flex-wrap justify-between gap-2">
        <div>
            @if($vehicle->exists)
                <button form="delete" class="px-4 py-2 rounded border border-red-300 text-red-700 hover:bg-red-50">Hapus</button>
            @endif
        </div>
        <div class="flex gap-2">
            <a href="{{ $vehicle->exists ? route('vehicles.show', $vehicle) : route('vehicles.index') }}" class="px-4 py-2 rounded border">Batal</a>
            <button class="bg-emerald-700 hover:bg-emerald-800 text-white rounded px-4 py-2">Simpan</button>
        </div>
    </div>
</form>
@if($vehicle->exists)
    <form id="delete" method="POST" action="{{ route('vehicles.destroy', $vehicle) }}" onsubmit="return confirm('Hapus kendaraan ini?')">@csrf @method('DELETE')</form>
@endif
@endsection
@push('scripts')
<script>
const own = document.getElementById('ownership'), rental = document.getElementById('rental_box');
const syncRental = () => { const sewa = own.value === 'sewa'; rental.hidden = !sewa; rental.querySelector('input').required = sewa; };
own.onchange = syncRental; syncRental();
</script>
@endpush
