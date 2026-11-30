@extends('layout')
@section('title', $vehicle->plate_number)
@section('content')
<div class="flex flex-wrap items-center justify-between gap-2 mb-4">
    <div>
        <h1 class="text-2xl font-bold">{{ $vehicle->plate_number }} <span class="font-normal text-slate-500">· {{ $vehicle->name }}</span></h1>
        <p class="text-sm text-slate-500">
            {{ \App\Models\Vehicle::TYPES[$vehicle->type] }} · {{ \App\Models\Vehicle::OWNERSHIPS[$vehicle->ownership] }}@if($vehicle->rental_company) ({{ $vehicle->rental_company }})@endif
            · {{ $vehicle->region->name }} · {{ angka($vehicle->fuel_ratio, 2) }} km/L
        </p>
    </div>
    <a href="{{ route('vehicles.edit', $vehicle) }}" class="px-4 py-2 rounded border bg-white hover:bg-slate-50">Ubah Data</a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @foreach([
        'Total Pemakaian' => $stats['trips'].' kali',
        'Total Jarak' => angka($stats['km']).' km',
        'Total BBM' => angka($stats['fuel'], 1).' L',
        'Terakhir Dipakai' => $stats['last_used'] ? \Illuminate\Support\Carbon::parse($stats['last_used'])->translatedFormat('d M Y') : '-',
    ] as $k => $v)
        <div class="bg-white rounded-xl shadow p-4"><p class="text-xs text-slate-500">{{ $k }}</p><p class="text-2xl font-bold">{{ $v }}</p></div>
    @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow p-4 lg:col-span-2">
        <h2 class="font-semibold mb-2">Pemakaian & Konsumsi BBM 12 Bulan Terakhir</h2>
        <canvas id="usage"></canvas>
    </div>
    <div class="bg-white rounded-xl shadow p-4">
        <h2 class="font-semibold mb-2">Jadwal Service</h2>
        <dl class="text-sm grid grid-cols-2 gap-2 mb-4">
            <dt class="text-slate-500">Terakhir</dt><dd>{{ $vehicle->last_service_at?->translatedFormat('d M Y') ?? '-' }}</dd>
            <dt class="text-slate-500">Berikutnya</dt><dd>@include('partials.service', ['v' => $vehicle])</dd>
        </dl>
        <h3 class="text-sm font-semibold mb-2">Catat Service</h3>
        @include('partials.errors')
        <form method="POST" action="{{ route('vehicles.services.store', $vehicle) }}" class="space-y-2 text-sm">@csrf
            @php($in = 'w-full border rounded px-2 py-1')
            <div class="grid grid-cols-2 gap-2">
                <div><label for="serviced_at" class="block text-xs mb-1">Tanggal service</label><input id="serviced_at" type="date" name="serviced_at" value="{{ old('serviced_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="{{ $in }}"></div>
                <div><label for="next_service_at" class="block text-xs mb-1">Service berikutnya</label><input id="next_service_at" type="date" name="next_service_at" value="{{ old('next_service_at', now()->addMonths(3)->toDateString()) }}" required class="{{ $in }}"></div>
            </div>
            <div><label for="description" class="block text-xs mb-1">Keterangan</label><input id="description" name="description" value="{{ old('description') }}" placeholder="mis. Ganti oli & filter" required class="{{ $in }}"></div>
            <div><label for="cost" class="block text-xs mb-1">Biaya (Rp, opsional)</label><input id="cost" type="number" min="0" name="cost" value="{{ old('cost') }}" class="{{ $in }}"></div>
            <button class="w-full bg-emerald-700 hover:bg-emerald-800 text-white rounded px-3 py-1.5">Simpan Service</button>
        </form>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-4">
    <div class="bg-white rounded-xl shadow lg:col-span-2">
        <h2 class="font-semibold p-4 pb-2">Riwayat Pemakaian</h2>
        <div class="overflow-x-auto"><table class="w-full text-sm">
            <thead class="bg-slate-50 text-left"><tr>@foreach(['Kode','Pegawai','Driver','Waktu','Jarak','BBM','Status'] as $h)<th class="p-3">{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse($bookings as $b)
                <tr class="border-t"><td class="p-3"><a href="{{ route('bookings.show', $b) }}" class="text-emerald-700 hover:underline">{{ $b->code }}</a></td>
                    <td class="p-3">{{ $b->employee_name }}</td><td class="p-3">{{ $b->driver->name }}</td>
                    <td class="p-3 whitespace-nowrap">{{ $b->start_at->format('d/m/y H:i') }}</td>
                    <td class="p-3 whitespace-nowrap">{{ angka($b->distance_km) }} km</td><td class="p-3 whitespace-nowrap">{{ angka($b->fuel_liters, 2) }} L</td>
                    <td class="p-3">@include('partials.status', ['s' => $b->status])</td></tr>
            @empty <tr><td colspan="7" class="p-4 text-center text-slate-500">Belum pernah dipakai.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="p-4">{{ $bookings->links() }}</div>
    </div>
    <div class="bg-white rounded-xl shadow p-4">
        <h2 class="font-semibold mb-3">Riwayat Service</h2>
        <ol class="space-y-3 text-sm">
            @forelse($vehicle->services as $s)
                <li class="border-l-2 border-emerald-600 pl-3">
                    <p class="font-medium">{{ $s->serviced_at->translatedFormat('d M Y') }} — {{ $s->description }}</p>
                    <p class="text-xs text-slate-500">
                        Berikutnya {{ $s->next_service_at->translatedFormat('d M Y') }}
                        @if($s->cost) · Rp {{ angka($s->cost) }} @endif
                        @if($s->creator) · oleh {{ $s->creator->name }} @endif
                    </p>
                </li>
            @empty <li class="text-slate-500">Belum ada catatan service.</li>
            @endforelse
        </ol>
    </div>
</div>
@endsection
@push('scripts')
<script type="module">
new Chart(document.getElementById('usage'), {type: 'bar', data: {labels: @json($chartLabels),
    datasets: [{label: 'Jumlah pemakaian', data: @json(array_column($monthly, 'trips')), backgroundColor: '#047857'},
               {label: 'BBM (L)', data: @json(array_map(fn ($m) => round($m['fuel'], 2), array_values($monthly))), type: 'line', borderColor: '#f59e0b', backgroundColor: '#f59e0b', yAxisID: 'y1', tension: .3}]},
    options: {scales: {y: {beginAtZero: true, ticks: {precision: 0}}, y1: {position: 'right', beginAtZero: true, grid: {drawOnChartArea: false}}}}});
</script>
@endpush
