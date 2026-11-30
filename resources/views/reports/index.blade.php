@extends('layout')
@section('title', 'Laporan')
@section('content')
<h1 class="text-2xl font-bold mb-4">Laporan Periodik Pemesanan</h1>
<form class="bg-white rounded-xl shadow p-4 flex flex-wrap gap-3 items-end mb-4">
    <div><label for="from" class="block text-sm">Dari</label><input id="from" type="date" name="from" value="{{ $from }}" class="border rounded px-2 py-1"></div>
    <div><label for="to" class="block text-sm">Sampai</label><input id="to" type="date" name="to" value="{{ $to }}" class="border rounded px-2 py-1"></div>
    <div><label for="status" class="block text-sm">Status</label>
        <select id="status" name="status" class="border rounded px-2 py-1"><option value="">Semua</option>
            @foreach(['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $k => $v)<option value="{{ $k }}" @selected(request('status') == $k)>{{ $v }}</option>@endforeach
        </select></div>
    <button class="bg-slate-700 text-white rounded px-4 py-1.5">Tampilkan</button>
    <button formaction="{{ route('reports.export') }}" class="bg-emerald-700 hover:bg-emerald-800 text-white rounded px-4 py-1.5">⬇ Export Excel</button>
</form>
@if($errors->any())<div class="mb-4 p-3 rounded bg-red-100 text-red-800 text-sm">{{ $errors->first() }}</div>@endif
<div class="bg-white rounded-xl shadow overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr>@foreach(['Kode','Pegawai','Kendaraan','Driver','Mulai','Jarak','BBM','Status'] as $h)<th class="p-3">{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($bookings as $b)
        <tr class="border-t"><td class="p-3">{{ $b->code }}</td><td class="p-3">{{ $b->employee_name }}</td><td class="p-3">{{ $b->vehicle->plate_number }}</td>
            <td class="p-3">{{ $b->driver->name }}</td><td class="p-3 whitespace-nowrap">{{ $b->start_at->format('d/m/Y H:i') }}</td>
            <td class="p-3">{{ $b->distance_km }}</td><td class="p-3">{{ $b->fuel_liters }}</td><td class="p-3">@include('partials.status', ['s' => $b->status])</td></tr>
    @empty <tr><td colspan="8" class="p-4 text-center text-slate-500">Tidak ada data pada periode ini.</td></tr>
    @endforelse
    </tbody>
    <tfoot class="bg-slate-50 font-semibold"><tr><td class="p-3" colspan="5">Total: {{ $bookings->count() }} pemesanan</td><td class="p-3">{{ $bookings->sum('distance_km') }}</td><td class="p-3">{{ $bookings->sum('fuel_liters') }}</td><td></td></tr></tfoot>
</table>
</div>
@endsection
