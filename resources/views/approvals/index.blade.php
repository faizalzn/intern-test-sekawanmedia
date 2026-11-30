@extends('layout')
@section('title', 'Persetujuan')
@section('content')
<h1 class="text-2xl font-bold mb-4">Persetujuan Saya</h1>
<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
@forelse($approvals as $a)
    @php($b = $a->booking)
    <div class="bg-white rounded-xl shadow p-4">
        <div class="flex justify-between items-start gap-2">
            <a href="{{ route('bookings.show', $b) }}" class="font-semibold text-emerald-700 hover:underline">{{ $b->code }}</a>
            @include('partials.status', ['s' => $a->status])
        </div>
        <p class="text-sm mt-1">{{ $b->employee_name }} → {{ $b->destination }}</p>
        <p class="text-xs text-slate-500">{{ $b->vehicle->plate_number }} · {{ $b->driver->name }} · {{ $b->start_at->translatedFormat('d M Y H:i') }}</p>
        <p class="text-xs mt-1">Level {{ $a->level }} dari {{ $b->approvals->count() }} · Booking: @include('partials.status', ['s' => $b->status])</p>
        @if($a->isActionable())
            @include('approvals.form', ['a' => $a])
        @elseif($a->status === 'pending' && $b->status === 'pending')
            <p class="text-xs text-slate-500 mt-2">Menunggu persetujuan level sebelumnya.</p>
        @endif
    </div>
@empty <p class="text-slate-500">Tidak ada persetujuan.</p>
@endforelse
</div>
<div class="mt-4">{{ $approvals->links() }}</div>
@endsection
