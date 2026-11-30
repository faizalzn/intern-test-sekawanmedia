@extends('layout')
@section('title', 'Driver')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-2 mb-4">
    <h1 class="text-2xl font-bold">Driver</h1>
    <a href="{{ route('drivers.create') }}" class="bg-emerald-700 hover:bg-emerald-800 text-white rounded px-4 py-2">+ Driver Baru</a>
</div>
<form class="flex flex-wrap gap-2 mb-4">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama driver" aria-label="Cari" class="border rounded px-3 py-2 flex-1 min-w-40 bg-white">
    <button class="bg-slate-700 text-white rounded px-4">Cari</button>
</form>
<div class="bg-white rounded-xl shadow overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr>@foreach(['Nama','Telepon','Region','Total Tugas','Tugas Berikutnya',''] as $h)<th class="p-3 whitespace-nowrap">{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($drivers as $d)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3 font-medium">{{ $d->name }}</td>
            <td class="p-3">{{ $d->phone ?? '-' }}</td>
            <td class="p-3">{{ $d->region->name }}</td>
            <td class="p-3">{{ $d->bookings_count }} kali</td>
            <td class="p-3 whitespace-nowrap">{{ $d->next_trip_at ? \Illuminate\Support\Carbon::parse($d->next_trip_at)->translatedFormat('d M Y H:i') : '-' }}</td>
            <td class="p-3"><a href="{{ route('drivers.edit', $d) }}" class="text-slate-600 hover:underline">Ubah</a></td>
        </tr>
    @empty <tr><td colspan="6" class="p-4 text-center text-slate-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $drivers->links() }}</div>
@endsection
