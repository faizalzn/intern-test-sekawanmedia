@extends('layout')
@section('title', 'Pemesanan')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-2 mb-4">
    <h1 class="text-2xl font-bold">Pemesanan Kendaraan</h1>
    @can('admin')<a href="{{ route('bookings.create') }}" class="bg-emerald-700 hover:bg-emerald-800 text-white rounded px-4 py-2">+ Pemesanan Baru</a>@endcan
</div>
<form class="flex flex-wrap gap-2 mb-4">
    <input name="q" value="{{ request('q') }}" placeholder="Cari kode / pegawai" aria-label="Cari" class="border rounded px-3 py-2 flex-1 min-w-40">
    <select name="status" aria-label="Status" class="border rounded px-2 py-2">
        <option value="">Semua status</option>
        @foreach(['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $k => $v)<option value="{{ $k }}" @selected(request('status') == $k)>{{ $v }}</option>@endforeach
    </select>
    <button class="bg-slate-700 text-white rounded px-4">Filter</button>
</form>
<div class="bg-white rounded-xl shadow overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr>@foreach(['Kode','Pegawai','Kendaraan','Driver','Waktu','Persetujuan','Status'] as $h)<th class="p-3">{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($bookings as $b)
        <tr class="border-t hover:bg-slate-50">
            <td class="p-3"><a href="{{ route('bookings.show', $b) }}" class="text-emerald-700 font-medium hover:underline">{{ $b->code }}</a></td>
            <td class="p-3">{{ $b->employee_name }}</td>
            <td class="p-3">{{ $b->vehicle->name }}<br><span class="text-xs text-slate-500">{{ $b->vehicle->plate_number }}</span></td>
            <td class="p-3">{{ $b->driver->name }}</td>
            <td class="p-3 whitespace-nowrap">{{ $b->start_at->format('d/m/y H:i') }}<br><span class="text-xs text-slate-500">s/d {{ $b->end_at->format('d/m/y H:i') }}</span></td>
            <td class="p-3">{{ $b->approvals->where('status', 'approved')->count() }}/{{ $b->approvals->count() }}</td>
            <td class="p-3">@include('partials.status', ['s' => $b->status])</td>
        </tr>
    @empty <tr><td colspan="7" class="p-4 text-center text-slate-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
