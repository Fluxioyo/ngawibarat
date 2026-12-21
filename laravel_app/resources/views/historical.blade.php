@extends('layout')
@section('title','Data Historis')
@section('content')
<h1 class="mb-6 text-3xl font-bold">Data Historis</h1>
<form method="GET" class="mb-4 rounded-xl border bg-white p-4">
<label class="text-sm">Filter rute
<select name="route" class="ml-2 rounded border p-2"><option value="">Semua rute</option>@foreach($routes as $route)<option value="{{ $route }}" @selected($routeFilter==$route)>{{ $route }}</option>@endforeach</select>
</label><button class="ml-3 rounded bg-emerald-700 px-4 py-2 text-white">Filter</button>
</form>
<div class="overflow-x-auto rounded-xl border bg-white">
<table class="w-full text-left text-sm"><thead class="bg-slate-100"><tr><th class="p-3">Rute</th><th class="p-3">Arah</th><th class="p-3">Waktu</th><th class="p-3">Jam</th><th class="p-3">Permintaan</th></tr></thead><tbody>
@forelse($rows as $row)<tr class="border-t"><td class="p-3">{{ $row['corridorID'] }}</td><td class="p-3">{{ $row['direction'] }}</td><td class="p-3">{{ $row['timestamp'] }}</td><td class="p-3">{{ $row['hour'] }}</td><td class="p-3">{{ $row['passenger_count'] }}</td></tr>@empty<tr><td colspan="5" class="p-6 text-slate-500">Tidak ada data.</td></tr>@endforelse
</tbody></table>
</div>
@endsection
