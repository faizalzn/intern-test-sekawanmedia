@extends('layout')
@section('title', 'Log Aplikasi')
@section('content')
<h1 class="text-2xl font-bold mb-4">Log Aplikasi</h1>
<div class="bg-white rounded-xl shadow overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-slate-50 text-left"><tr>@foreach(['Waktu','User','Aksi','Deskripsi','IP'] as $h)<th class="p-3">{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach($logs as $l)
        <tr class="border-t"><td class="p-3 whitespace-nowrap">{{ $l->created_at->format('d/m/Y H:i:s') }}</td><td class="p-3">{{ $l->user?->name ?? '-' }}</td>
            <td class="p-3"><code class="text-xs bg-slate-100 px-1 rounded">{{ $l->action }}</code></td><td class="p-3">{{ $l->description }}</td><td class="p-3">{{ $l->ip_address }}</td></tr>
    @endforeach
    </tbody>
</table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
