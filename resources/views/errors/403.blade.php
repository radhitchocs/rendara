@extends('layouts.app')

@section('title', 'Akses ditolak — SIPinjam FIK')

@section('content')
@php($borrowerAtPanel = auth()->user()?->role->isBorrower() && request()->is('admin', 'admin/*'))
<div class="mx-auto max-w-2xl px-4 py-16 sm:px-6">
    <p class="text-[15px] font-semibold text-brand">403 · Akses ditolak</p>

    @if ($borrowerAtPanel)
        <h1 class="mt-1 text-[30px] font-extrabold leading-tight text-ink">Akun ini tidak punya akses panel pengelola</h1>
        <p class="mt-4 text-[16px] leading-relaxed text-gray-800">
            Anda masuk sebagai <b class="text-ink">{{ auth()->user()->name }}</b> ({{ auth()->user()->email }}), yaitu akun peminjam.
            Panel pengelola hanya untuk laboran, Tata Usaha, pimpinan, dan superadmin.
        </p>
        <div class="mt-8 flex flex-wrap gap-3 border-t-[3px] border-ink pt-6">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <input type="hidden" name="to_login" value="1">
                <button type="submit" class="rd-btn-primary">Keluar dan masuk dengan akun lain</button>
            </form>
            <a href="{{ route('bookings.index') }}" class="rd-btn-outline">Ke Pengajuan saya</a>
        </div>
    @else
        <h1 class="mt-1 text-[30px] font-extrabold leading-tight text-ink">Anda tidak punya akses ke halaman ini</h1>
        <p class="mt-4 text-[16px] leading-relaxed text-gray-800">
            Halaman ini hanya dapat dibuka oleh pengguna dengan peran tertentu. Bila Anda merasa seharusnya punya akses, hubungi pengelola aplikasi.
        </p>
        <div class="mt-8 flex flex-wrap gap-3 border-t-[3px] border-ink pt-6">
            <a href="{{ route('home') }}" class="rd-btn-primary">Kembali ke beranda</a>
        </div>
    @endif
</div>
@endsection
