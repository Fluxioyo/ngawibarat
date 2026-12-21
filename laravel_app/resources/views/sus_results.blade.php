@extends('layout')
@section('title','Hasil SUS')
@section('content')
<div class="mb-6 flex items-center justify-between"><h1 class="text-3xl font-bold">Hasil SUS</h1><form method="POST" action="{{ route('sus.logout') }}">@csrf<button class="text-sm text-slate-600">Keluar</button></form></div>
<div class="mb-6 grid gap-4 md:grid-cols-2"><div class="rounded-xl border bg-white p-5"><p class="text-sm text-slate-500">Jumlah responden</p><p class="text-3xl font-bold">{{ $count }}</p></div><div class="rounded-xl border bg-white p-5"><p class="text-sm text-slate-500">Rata-rata SUS</p><p class="text-3xl font-bold">{{ $average ?? 'Belum ada data' }}</p></div></div>
<div class="rounded-xl border bg-white p-5"><h2 class="mb-4 font-semibold">Distribusi skor (rentang 20 poin)</h2><canvas id="susChart"></canvas></div>
<div class="mt-6 overflow-x-auto rounded-xl border bg-white"><table class="w-full text-sm"><thead class="bg-slate-100"><tr><th class="p-3">No.</th><th class="p-3">SUS</th><th class="p-3">Waktu</th></tr></thead><tbody>@forelse($responses as $response)<tr class="border-t"><td class="p-3">{{ $loop->iteration }}</td><td class="p-3">{{ number_format($response->sus_score,1) }}</td><td class="p-3">{{ $response->created_at->format('Y-m-d H:i') }}</td></tr>@empty<tr><td colspan="3" class="p-6 text-slate-500">Belum ada tanggapan.</td></tr>@endforelse</tbody></table></div>
<p class="mt-5 text-xs text-slate-500">Interpretasi: nilai SUS umumnya menggunakan acuan penelitian yang diakui; jangan mencampur skor mentah dengan grade atau interpretasi acceptability tanpa konteks. Belum ada klaim hasil sampai tanggapan nyata tersedia.</p>
<script>new Chart(document.getElementById('susChart'),{type:'bar',data:{labels:['0–19','20–39','40–59','60–79','80–100'],datasets:[{label:'Responden',data:@json($distribution),backgroundColor:'#059669'}]}})</script>
@endsection
