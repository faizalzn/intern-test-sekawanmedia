@extends('layout')
@section('title', $driver->exists ? 'Ubah Driver' : 'Driver Baru')
@section('content')
<h1 class="text-2xl font-bold mb-4">{{ $driver->exists ? 'Ubah Driver '.$driver->name : 'Driver Baru' }}</h1>
@include('partials.errors')
<form method="POST" action="{{ $driver->exists ? route('drivers.update', $driver) : route('drivers.store') }}" class="bg-white rounded-xl shadow p-6 grid md:grid-cols-2 gap-4 max-w-3xl">@csrf
    @if($driver->exists) @method('PUT') @endif
    @php($in = 'w-full border rounded px-3 py-2')
    <div><label for="name" class="block text-sm mb-1">Nama</label><input id="name" name="name" value="{{ old('name', $driver->name) }}" required class="{{ $in }}"></div>
    <div><label for="phone" class="block text-sm mb-1">Telepon</label><input id="phone" type="tel" name="phone" value="{{ old('phone', $driver->phone) }}" class="{{ $in }}"></div>
    <div class="md:col-span-2"><label for="region_id" class="block text-sm mb-1">Region / Lokasi</label>
        <select id="region_id" name="region_id" required class="{{ $in }}"><option value="">— pilih —</option>
            @foreach($regions as $r)<option value="{{ $r->id }}" @selected(old('region_id', $driver->region_id) == $r->id)>{{ $r->name }}</option>@endforeach
        </select></div>
    <div class="md:col-span-2 flex flex-wrap justify-between gap-2">
        <div>
            @if($driver->exists)
                <button form="delete" class="px-4 py-2 rounded border border-red-300 text-red-700 hover:bg-red-50">Hapus</button>
            @endif
        </div>
        <div class="flex gap-2">
            <a href="{{ route('drivers.index') }}" class="px-4 py-2 rounded border">Batal</a>
            <button class="bg-emerald-700 hover:bg-emerald-800 text-white rounded px-4 py-2">Simpan</button>
        </div>
    </div>
</form>
@if($driver->exists)
    <form id="delete" method="POST" action="{{ route('drivers.destroy', $driver) }}" onsubmit="return confirm('Hapus driver ini?')">@csrf @method('DELETE')</form>
@endif
@endsection
