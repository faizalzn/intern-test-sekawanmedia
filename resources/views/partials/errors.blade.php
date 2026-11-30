@if($errors->any())
    <div class="mb-4 p-3 rounded bg-red-100 text-red-800 text-sm" role="alert"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
