@extends('layout')
@section('title','SUS Terkirim')
@section('content')
<div class="mx-auto max-w-xl rounded-xl border bg-white p-8 text-center"><h1 class="text-2xl font-bold text-emerald-700">Terima kasih</h1><p class="mt-3 text-slate-600">Tanggapan SUS telah dikirim dan disimpan.</p><a class="mt-5 inline-block rounded bg-emerald-700 px-4 py-2 text-white" href="{{ route('dashboard') }}">Kembali ke dashboard</a></div>
@endsection
