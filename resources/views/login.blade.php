@extends('layout')
@section('title', 'Login')
@section('content')
<div class="max-w-sm mx-auto mt-16 bg-white p-6 rounded-xl shadow">
    <h1 class="text-xl font-bold tracking-tight mb-1">NikelFleet</h1>
    <p class="text-sm text-slate-500 mb-6">Sistem Pemesanan Kendaraan</p>
    <form method="POST" action="{{ url('/login') }}" class="space-y-4">@csrf
        <div>
            <label for="email" class="block text-sm mb-1">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="w-full border rounded px-3 py-2">
            @error('email')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="block text-sm mb-1">Password</label>
            <input id="password" name="password" type="password" required class="w-full border rounded px-3 py-2">
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> Ingat saya</label>
        <button class="w-full bg-emerald-700 hover:bg-emerald-800 text-white rounded py-2">Masuk</button>
    </form>
</div>
@endsection
