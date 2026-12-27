@extends('layouts.app')
@section('content')
<x-banner :back="route('admin.dashboard')" back-label="Kembali ke dasbor admin" title="Pesanan dan bagi hasil" sub="Ruang kontrol" :crumbs="['Admin' => route('admin.dashboard'), 'Pesanan' => null]" />
<div class="g-page bg-admin">
<section class="mx-auto max-w-6xl px-6 py-6">
    <div class="g-card mt-6 overflow-x-auto"><table class="g-table"><thead><tr><th>Karya</th><th>Pembeli</th><th>Harga palu</th><th>Seniman</th><th>Galeri</th><th>Platform</th><th>Status</th></tr></thead><tbody>
    @foreach ($orders as $o)<tr><td>{{ $o->lot->artwork->title }}</td><td>{{ $o->buyer->name }}</td><td>@rp($o->hammer_price)</td><td>@rp($o->artist_share)</td><td>@rp($o->gallery_share)</td><td>@rp($o->platform_share)</td><td>{{ ['paid' => 'Lunas', 'pending' => 'Menunggu', 'expired' => 'Kedaluwarsa'][$o->status] }}</td></tr>@endforeach
    </tbody></table></div>{{ $orders->links() }}
</section>
</div>
@endsection