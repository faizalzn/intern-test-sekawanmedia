@if(! $v->next_service_at)
    <span class="text-xs text-slate-400">—</span>
@elseif($v->isServiceOverdue())
    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">Lewat · {{ $v->next_service_at->translatedFormat('d M Y') }}</span>
@elseif($v->isServiceDueSoon())
    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-800">Segera · {{ $v->next_service_at->translatedFormat('d M Y') }}</span>
@else
    <span class="text-sm">{{ $v->next_service_at->translatedFormat('d M Y') }}</span>
@endif
