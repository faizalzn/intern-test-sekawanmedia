<form method="POST" action="{{ route('approvals.update', $a) }}" class="mt-2 space-y-2">@csrf @method('PUT')
    <input name="note" placeholder="Catatan (opsional)" aria-label="Catatan" class="w-full border rounded px-2 py-1 text-sm">
    <div class="flex gap-2">
        <button name="decision" value="approved" class="flex-1 bg-emerald-700 hover:bg-emerald-800 text-white rounded px-3 py-1 text-sm">Setujui</button>
        <button name="decision" value="rejected" onclick="return confirm('Tolak pemesanan ini?')" class="flex-1 bg-red-600 hover:bg-red-700 text-white rounded px-3 py-1 text-sm">Tolak</button>
    </div>
</form>
