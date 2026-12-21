@extends('layout')
@section('title','Evaluasi SUS')
@section('content')
<h1 class="mb-2 text-3xl font-bold">System Usability Scale</h1>
<p class="mb-6 text-slate-600">Jawab 10 pertanyaan pada skala 1–5. Satu tanggapan per sesi browser.</p>
<form method="POST" action="{{ route('sus.store') }}" class="rounded-xl border bg-white p-6">
@csrf
@foreach($questions as $number=>$question)
<fieldset class="border-b py-5"><legend class="mb-3 font-semibold">Q{{ $number }}. {{ $question }}</legend>
<div class="grid grid-cols-2 gap-2 md:grid-cols-5">@for($value=1;$value<=5;$value++)<label class="rounded border p-2 text-sm"><input type="radio" name="q{{ $number }}" value="{{ $value }}" required @checked(old('q'.$number)==$value)> {{ $value }} - {{ ['Sangat Tidak Setuju','Tidak Setuju','Netral','Setuju','Sangat Setuju'][$value-1] }}</label>@endfor</div>
</fieldset>
@endforeach
<button class="mt-6 rounded-lg bg-emerald-700 px-5 py-3 font-semibold text-white">Kirim Penilaian</button>
</form>
@endsection
