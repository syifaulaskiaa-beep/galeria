@extends('layouts.app')
@section('content')
<x-banner :back="route('admin.dashboard')" back-label="Kembali ke dasbor admin" title="Pengguna" sub="Ruang kontrol" :crumbs="['Admin' => route('admin.dashboard'), 'Pengguna' => null]" />
<div class="g-page bg-admin">
<section class="mx-auto max-w-5xl px-6 py-6">
    <div class="g-card mt-6 overflow-x-auto"><table class="g-table"><thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th></th></tr></thead><tbody>
    @foreach ($users as $u)<tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td>
        <td colspan="2">@if ($u->id === auth()->id())<span class="g-chip g-chip-gold">{{ $u->roleLabel() }} (Anda)</span>@else
            <form method="POST" action="{{ route('admin.users.role', $u) }}" class="flex gap-2">@csrf<select name="role" class="g-field w-auto py-2" aria-label="Peran {{ $u->name }}">@foreach (\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected($u->role === $k)>{{ $v }}</option>@endforeach</select><button class="g-btn g-btn-sm">Simpan</button></form>@endif</td></tr>@endforeach
    </tbody></table></div>
</section>
</div>
@endsection
