@extends('layout')
@section('title','Prediksi Permintaan')
@section('content')
<h1 class="mb-6 text-3xl font-bold">Prediksi Permintaan Penumpang</h1>
@if(session('error'))<div class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-red-700">{{ session('error') }}</div>@endif
@if(session('prediction_result'))
<div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-6">
    <p class="text-sm text-emerald-700">Estimasi untuk rute {{ session('prediction_route') }}</p>
    <p class="mt-2 text-4xl font-bold text-emerald-800">{{ number_format(session('prediction_result'),2) }}</p>
    <p class="text-sm text-slate-600">transaksi tap-in/jam · {{ session('prediction_model') }}</p>
    <p class="mt-3 text-xs text-slate-500">Estimasi permintaan, bukan okupansi bus atau jumlah penumpang aktual.</p>
</div>
@endif
<form method="POST" action="{{ route('predict.store') }}" class="grid gap-4 rounded-xl border bg-white p-6 md:grid-cols-2">
@csrf
<label>Rute<select name="route" required class="mt-1 w-full rounded border p-2"><option value="">Pilih rute</option>@foreach($routes as $route)<option value="{{ $route }}" @selected(old('route')==$route)>{{ $route }}</option>@endforeach</select></label>
<label> Arah<select name="direction" class="mt-1 w-full rounded border p-2"><option value="0" @selected(old('direction',0)==0)>0</option><option value="1" @selected(old('direction')==1)>1</option></select></label>
<label>Tanggal<input type="date" name="prediction_date" value="{{ old('prediction_date','2023-04-25') }}" required class="mt-1 w-full rounded border p-2"></label>
<label>Jam<select name="hour" class="mt-1 w-full rounded border p-2">@for($i=0;$i<24;$i++)<option value="{{ $i }}" @selected(old('hour')==$i)>{{ $i }}:00</option>@endfor</select></label>
<div class="md:col-span-2"><button class="rounded-lg bg-emerald-700 px-5 py-3 font-semibold text-white">Prediksi</button></div>
</form>
<div class="mt-6 rounded-xl border bg-white p-5 text-sm text-slate-600">@if($modelInfo)<strong>Model:</strong> {{ $modelInfo['name'] ?? 'Tidak tersedia' }} · @endif Prediksi menggunakan data historis April 2023 dan fitur temporal; hasil dapat mempunyai ketidakpastian tinggi.</div>
@endsection
