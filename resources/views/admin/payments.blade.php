@extends('layouts.app')
@section('content')
<x-banner :back="route('admin.dashboard')" back-label="Kembali ke dasbor admin" title="Verifikasi pembayaran" sub="Ruang kontrol" :crumbs="['Admin' => route('admin.dashboard'), 'Pembayaran' => null]" />
<div class="g-page bg-admin">
<section class="mx-auto max-w-6xl px-6 py-6">
    <p class="g-muted text-sm">Cocokkan dengan uang yang benar-benar masuk di rekening sebelum menekan Terima. Foto bukti bisa dipalsukan.</p>
    <div class="g-card mt-4 overflow-x-auto"><table class="g-table"><thead><tr><th>Referensi</th><th>Nama</th><th>Jenis</th><th>Jumlah</th><th>Bukti</th><th>Tindakan</th></tr></thead><tbody>
    @forelse ($payments as $p)
        <tr><td>{{ $p->reference }}</td><td>{{ $users[$p->user_id] ?? '-' }}</td><td>{{ $p->type === 'deposit' ? 'Deposit' : 'Pelunasan' }}</td><td>@rp($p->amount)</td>
        <td>@if (! empty($p->payload['bukti']))<a class="underline" target="_blank" href="{{ route('admin.payments.proof', $p) }}">Lihat</a>@endif</td>
        <td>@if ($p->status === 'review')
            <form method="POST" action="{{ route('admin.payments.approve', $p) }}">@csrf<button class="g-btn g-btn-sm">Terima</button></form>
            <form method="POST" action="{{ route('admin.payments.reject', $p) }}" class="mt-2 flex gap-2">@csrf<input name="alasan" required maxlength="200" placeholder="Alasan ditolak" class="rounded border px-2 text-sm"><button class="g-btn g-btn-ghost g-btn-sm">Tolak</button></form>
        @else {{ $p->status === 'paid' ? 'Diterima' : 'Ditolak' }} @endif</td></tr>
    @empty
        <tr><td colspan="6">Belum ada bukti pembayaran.</td></tr>
    @endforelse
    </tbody></table></div>{{ $payments->links() }}
</section>
</div>
@endsection
