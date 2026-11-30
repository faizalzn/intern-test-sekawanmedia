<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · Pemesanan Kendaraan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
@auth
<nav class="bg-emerald-800 text-white">
    <div class="max-w-7xl mx-auto px-4 flex flex-wrap items-center justify-between gap-2 py-3">
        <a href="{{ route('dashboard') }}" class="font-bold">🚙 NikelFleet</a>
        <input type="checkbox" id="nav" class="peer hidden">
        <label for="nav" class="md:hidden cursor-pointer px-2" aria-label="Menu">☰</label>
        <div class="hidden peer-checked:flex md:flex flex-col md:flex-row w-full md:w-auto gap-1 md:gap-4 text-sm">
            @php($links = ['dashboard' => 'Dashboard', 'bookings.index' => 'Pemesanan', 'approvals.index' => 'Persetujuan'])
            @can('admin') @php($links += ['vehicles.index' => 'Kendaraan', 'drivers.index' => 'Driver', 'reports.index' => 'Laporan', 'logs' => 'Log']) @endcan
            @foreach($links as $r => $label)
                <a href="{{ route($r) }}" class="px-2 py-1 rounded {{ request()->routeIs(explode('.', $r)[0].'*') ? 'bg-emerald-950' : 'hover:bg-emerald-700' }}">{{ $label }}</a>
            @endforeach
            <form method="POST" action="{{ route('logout') }}" class="md:ml-4">@csrf
                <button class="px-2 py-1 rounded hover:bg-emerald-700">Keluar ({{ auth()->user()->name }})</button>
            </form>
        </div>
    </div>
</nav>
@endauth
<main class="max-w-7xl mx-auto p-4">
    @foreach(['success' => 'bg-emerald-100 text-emerald-800', 'error' => 'bg-red-100 text-red-800'] as $k => $c)
        @if(session($k))<div class="mb-4 p-3 rounded {{ $c }}" role="alert">{{ session($k) }}</div>@endif
    @endforeach
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
