@extends('layouts.app')
@section('content')
<x-banner :back="route('admin.dashboard')" back-label="Kembali ke dasbor admin" title="Audit log" sub="Ruang kontrol" :crumbs="['Admin' => route('admin.dashboard'), 'Audit log' => null]" />
<div class="g-page bg-admin">
<section class="mx-auto max-w-6xl px-6 py-6">
    <div class="g-card mt-6 overflow-x-auto"><table class="g-table"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Tindakan</th><th>Objek</th><th>Rincian</th><th>IP</th></tr></thead><tbody>
    @foreach ($logs as $l)<tr><td>{{ $l->created_at->format('d/m H:i:s') }}</td><td>{{ $l->user?->name ?? 'sistem' }}</td><td><b>{{ $l->action }}</b></td><td>{{ $l->subject_type }} {{ $l->subject_id }}</td><td class="g-muted max-w-xs break-words text-xs">{{ $l->meta ? json_encode($l->meta) : '' }}</td><td>{{ $l->ip }}</td></tr>@endforeach
    </tbody></table></div>{{ $logs->links() }}
</section>
</div>
@endsection
