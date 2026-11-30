@extends('layout')
@section('title', 'Pemesanan Baru')
@section('content')
<h1 class="text-2xl font-bold mb-4">Pemesanan Baru</h1>
@if($errors->any())
    <div class="mb-4 p-3 rounded bg-red-100 text-red-800 text-sm" role="alert"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
<form method="POST" action="{{ route('bookings.store') }}" class="bg-white rounded-xl shadow p-6 grid md:grid-cols-2 gap-4">@csrf
    @php($in = 'w-full border rounded px-3 py-2')
    <div><label for="employee_name" class="block text-sm mb-1">Nama Pegawai Pemesan</label><input id="employee_name" name="employee_name" value="{{ old('employee_name') }}" required class="{{ $in }}"></div>
    <div><label for="destination" class="block text-sm mb-1">Tujuan</label><input id="destination" name="destination" value="{{ old('destination') }}" required class="{{ $in }}"></div>
    <div class="md:col-span-2"><label for="purpose" class="block text-sm mb-1">Keperluan</label><input id="purpose" name="purpose" value="{{ old('purpose') }}" required class="{{ $in }}"></div>
    <div><label for="vehicle_id" class="block text-sm mb-1">Kendaraan</label>
        <select id="vehicle_id" name="vehicle_id" required class="{{ $in }}"><option value="">— pilih —</option>
            @foreach($vehicles as $v)
                <option value="{{ $v->id }}" @selected(old('vehicle_id') == $v->id) @disabled($v->isServiceOverdue())>
                    {{ $v->label() }} ({{ \App\Models\Vehicle::TYPES[$v->type] }}, {{ \App\Models\Vehicle::OWNERSHIPS[$v->ownership] }}) — {{ $v->region->name }}
                    @if($v->isServiceOverdue()) ⛔ lewat jadwal service @elseif($v->isServiceDueSoon()) ⚠ service {{ $v->next_service_at->translatedFormat('d M') }} @endif
                </option>
            @endforeach
        </select>
        <p class="text-xs text-slate-500 mt-1">Kendaraan yang melewati jadwal service tidak dapat dipesan sampai service dicatat.</p></div>
    <div><label for="driver_id" class="block text-sm mb-1">Driver</label>
        <select id="driver_id" name="driver_id" required class="{{ $in }}"><option value="">— pilih —</option>
            @foreach($drivers as $d)<option value="{{ $d->id }}" @selected(old('driver_id') == $d->id)>{{ $d->name }}</option>@endforeach
        </select></div>
    <div><label for="start_at" class="block text-sm mb-1">Mulai</label><input id="start_at" type="datetime-local" name="start_at" value="{{ old('start_at') }}" required class="{{ $in }}"></div>
    <div><label for="end_at" class="block text-sm mb-1">Selesai</label><input id="end_at" type="datetime-local" name="end_at" value="{{ old('end_at') }}" required class="{{ $in }}"></div>
    <div><label for="distance_km" class="block text-sm mb-1">Estimasi Jarak (km) <span class="text-slate-400">— untuk hitung BBM</span></label><input id="distance_km" type="number" min="0" name="distance_km" value="{{ old('distance_km') }}" class="{{ $in }}"></div>

    <fieldset class="md:col-span-2 border rounded p-4">
        <legend class="px-1 text-sm font-semibold">Pihak yang Menyetujui (berjenjang, min. 2 level)</legend>
        <div id="levels" class="space-y-2">
            @foreach(old('approvers', [null, null]) as $i => $sel)
                <div class="flex gap-2 items-center level">
                    <span class="text-sm w-16 shrink-0">Level <b>{{ $i + 1 }}</b></span>
                    <select name="approvers[]" required aria-label="Approver level {{ $i + 1 }}" class="{{ $in }}"><option value="">— pilih —</option>
                        @foreach($approvers as $a)<option value="{{ $a->id }}" @selected($sel == $a->id)>{{ $a->name }} — {{ $a->position }}</option>@endforeach
                    </select>
                </div>
            @endforeach
        </div>
        <div class="flex gap-2 mt-2 text-sm">
            <button type="button" id="add" class="px-3 py-1 rounded border">+ Level</button>
            <button type="button" id="del" class="px-3 py-1 rounded border">− Level</button>
        </div>
    </fieldset>
    <div class="md:col-span-2 flex justify-end gap-2">
        <a href="{{ route('bookings.index') }}" class="px-4 py-2 rounded border">Batal</a>
        <button class="bg-emerald-700 hover:bg-emerald-800 text-white rounded px-4 py-2">Simpan</button>
    </div>
</form>
@endsection
@push('scripts')
<script>
const box = document.getElementById('levels');
const renum = () => box.querySelectorAll('.level').forEach((el, i) => el.querySelector('b').textContent = i + 1);
document.getElementById('add').onclick = () => {
    const c = box.lastElementChild.cloneNode(true); c.querySelector('select').value = ''; box.append(c); renum();
};
document.getElementById('del').onclick = () => { if (box.children.length > 2) box.lastElementChild.remove(); };
</script>
@endpush
