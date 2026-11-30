@extends('layout')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-2 mb-4">
    <h1 class="text-2xl font-bold">Dashboard</h1>
    <form class="flex gap-2 items-center"><label for="year" class="text-sm">Tahun</label>
        <select id="year" name="year" onchange="this.form.submit()" class="border rounded px-2 py-1">
            @for($y = now()->year; $y >= now()->year - 3; $y--)<option @selected($y == $year)>{{ $y }}</option>@endfor
        </select>
    </form>
</div>

@if($myPending)
    <a href="{{ route('approvals.index') }}" class="block mb-4 p-3 rounded bg-amber-100 text-amber-900">Anda memiliki <b>{{ $myPending }}</b> persetujuan yang menunggu →</a>
@endif

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @foreach(['Total Pemesanan' => $stats['total'], 'Menunggu Persetujuan' => $stats['pending'], 'Disetujui' => $stats['approved'], 'Estimasi BBM (L)' => angka($stats['fuel'], 1)] as $k => $v)
        <div class="bg-white rounded-xl shadow p-4"><p class="text-xs text-slate-500">{{ $k }}</p><p class="text-2xl font-bold">{{ $v }}</p></div>
    @endforeach
</div>

<div class="grid lg:grid-cols-2 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow p-4"><h2 class="font-semibold mb-2">Pemakaian per Bulan</h2><canvas id="monthly"></canvas></div>
    <div class="bg-white rounded-xl shadow p-4"><h2 class="font-semibold mb-2">Pemakaian & BBM per Kendaraan</h2><canvas id="vehicle"></canvas></div>
</div>

<div class="bg-white rounded-xl shadow p-4">
    <h2 class="font-semibold mb-2">Jadwal Service ≤ 14 hari</h2>
    <div class="overflow-x-auto"><table class="w-full text-sm">
        <thead class="text-left text-slate-500"><tr><th class="py-1">Kendaraan</th><th>Plat</th><th>Service Terakhir</th><th>Service Berikutnya</th></tr></thead>
        <tbody>
        @forelse($serviceDue as $v)
            <tr class="border-t"><td class="py-1">{{ $v->name }}</td>
                <td>@can('admin')<a href="{{ route('vehicles.show', $v) }}" class="text-emerald-700 hover:underline">{{ $v->plate_number }}</a>@else{{ $v->plate_number }}@endcan</td><td>{{ $v->last_service_at?->translatedFormat('d M Y') }}</td>
                <td class="{{ $v->next_service_at->isPast() ? 'text-red-600 font-semibold' : '' }}">{{ $v->next_service_at->translatedFormat('d M Y') }}</td></tr>
        @empty <tr><td colspan="4" class="py-2 text-slate-500">Tidak ada.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection

@push('scripts')
<script type="module">
const monthly = document.getElementById('monthly'), vehicle = document.getElementById('vehicle');
new Chart(monthly, {type: 'line', data: {labels: @json($monthLabels),
    datasets: [{label: 'Pemesanan disetujui', data: @json($perMonth), borderColor: '#047857', backgroundColor: '#04785733', fill: true, tension: .3}]},
    options: {scales: {y: {beginAtZero: true, ticks: {precision: 0}}}}});
new Chart(vehicle, {type: 'bar', data: {labels: @json($perVehicle->map(fn ($v) => $v->plate_number)),
    datasets: [{label: 'Jumlah pemakaian', data: @json($perVehicle->pluck('bookings_count')), backgroundColor: '#047857', yAxisID: 'y'},
               {label: 'BBM (L)', data: @json($perVehicle->map(fn ($v) => (float) $v->bookings_sum_fuel_liters)), backgroundColor: '#f59e0b', yAxisID: 'y1'}]},
    options: {scales: {
        y: {beginAtZero: true, ticks: {precision: 0}, title: {display: true, text: 'Pemakaian (kali)'}},
        y1: {position: 'right', beginAtZero: true, grid: {drawOnChartArea: false}, title: {display: true, text: 'BBM (L)'}},
    }}});
</script>
@endpush
