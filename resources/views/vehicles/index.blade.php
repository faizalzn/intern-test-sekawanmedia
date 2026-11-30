@extends('layout')
@section('title', 'Kendaraan')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-2 mb-4">
    <h1 class="text-2xl font-bold">Kendaraan</h1>
    <a href="{{ route('vehicles.create') }}" class="bg-emerald-700 hover:bg-emerald-800 text-white rounded px-4 py-2">+ Kendaraan Baru</a>
</div>
<form class="flex flex-wrap gap-2 mb-4">
    <input name="q" value="{{ request('q') }}" placeholder="Cari plat / nama" aria-label="Cari" class="border rounded px-3 py-2 flex-1 min-w-40 bg-white">
    <select name="type" aria-label="Jenis" class="border rounded px-2 py-2 bg-white">
        <option value="">Semua jenis</option>
        @foreach(\App\Models\Vehicle::TYPES as $k => $label)<option value="{{ $k }}" @selected(request('type') == $k)>{{ $label }}</option>@endforeach
    </select>
    <select name="ownership" aria-label="Kepemilikan" class="border rounded px-2 py-2 bg-white">
        <option value="">Semua kepemilikan</option>
        @foreach(\App\Models\Vehicle::OWNERSHIPS as $k => $label)<option value="{{ $k }}" @selected(request('ownership') == $k)>{{ $label }}</option>@endforeach
    </select>
    <button class="bg-slate-700 text-white rounded px-4">Filter</button>
</form>
<div class="bg-white rounded-xl shadow overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr>@foreach(['Kendaraan','Jenis','Kepemilikan','Region','Rasio BBM','Pemakaian','Total BBM','Service Berikutnya',''] as $h)<th class="p-3 whitespace-nowrap">{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($vehicles as $v)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3"><a href="{{ route('vehicles.show', $v) }}" class="text-emerald-700 font-medium hover:underline">{{ $v->plate_number }}</a><br><span class="text-xs text-slate-500">{{ $v->name }}</span></td>
            <td class="p-3">{{ \App\Models\Vehicle::TYPES[$v->type] }}</td>
            <td class="p-3">{{ \App\Models\Vehicle::OWNERSHIPS[$v->ownership] }}@if($v->rental_company)<br><span class="text-xs text-slate-500">{{ $v->rental_company }}</span>@endif</td>
            <td class="p-3">{{ $v->region->name }}</td>
            <td class="p-3 whitespace-nowrap">{{ (float) $v->fuel_ratio }} km/L</td>
            <td class="p-3">{{ $v->bookings_count }}×</td>
            <td class="p-3 whitespace-nowrap">{{ number_format((float) $v->bookings_sum_fuel_liters, 1) }} L</td>
            <td class="p-3">@include('partials.service', ['v' => $v])</td>
            <td class="p-3"><a href="{{ route('vehicles.edit', $v) }}" class="text-slate-600 hover:underline">Ubah</a></td>
        </tr>
    @empty <tr><td colspan="9" class="p-4 text-center text-slate-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $vehicles->links() }}</div>
@endsection
