@extends('layout')
@section('title','Login Hasil SUS')
@section('content')
<form method="POST" action="{{ route('sus.authenticate') }}" class="mx-auto max-w-md rounded-xl border bg-white p-6">
@csrf<h1 class="mb-5 text-2xl font-bold">Login Admin SUS</h1>
<input type="password" name="password" required class="w-full rounded border p-3" placeholder="Password">
@error('password')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
<button class="mt-4 w-full rounded bg-emerald-700 px-4 py-3 font-semibold text-white">Masuk</button>
</form>
@endsection
