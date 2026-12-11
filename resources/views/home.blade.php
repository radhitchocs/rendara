@extends('layouts.app')

@section('title', 'Denah Gedung Giri Santika II — SIPinjam FIK')

@section('app')
<div class="flex h-dvh flex-col">
    {{-- Kepala tipis: identitas, jam besar, akun --}}
    <header class="relative z-[70] flex h-16 flex-none items-center gap-4 border-b border-gray-300 bg-white px-4 sm:px-5">
        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3" aria-label="SIPinjam FIK">
            <img src="{{ asset('images/logo.svg') }}" alt="" class="h-9 w-9 flex-none">
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-[17px] font-extrabold tracking-tight text-ink sm:text-[19px]">{{ $building->name }}</span>
                <span class="block truncate text-xs font-semibold text-brand">SIPinjam FIK · {{ config('sipinjam.institution.short') }}</span>
            </span>
        </a>

        <div class="ml-auto hidden items-baseline gap-3 md:flex" x-data="clock" aria-live="off">
            <time class="text-[34px] font-extrabold leading-none tracking-tight text-ink tabular-nums" x-text="time" datetime="">--.--</time>
            <span class="text-[15px] font-semibold text-gray-700" x-text="date"></span>
        </div>

        <nav class="ml-auto hidden flex-none items-center gap-1 text-[15px] font-semibold sm:flex md:ml-6" aria-label="Navigasi utama">
            <a href="{{ route('guide') }}" class="rounded-md px-3 py-2 text-gray-700 hover:bg-gray-100 hover:text-ink">Panduan</a>
            @auth
                <a href="{{ route('bookings.index') }}" class="rounded-md px-3 py-2 text-gray-700 hover:bg-gray-100 hover:text-ink">Pengajuan saya</a>
                @unless (auth()->user()->role->isBorrower())
                    <a href="/admin" class="hidden rounded-md px-3 py-2 text-gray-700 hover:bg-gray-100 hover:text-ink lg:inline-block">Panel</a>
                @endunless
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm font-semibold text-gray-700 hover:bg-gray-100" title="Keluar ({{ auth()->user()->name }})">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="rounded-md bg-brand px-4 py-2 font-bold text-white hover:bg-brand-strong">Masuk</a>
            @endauth
        </nav>
        <div class="ml-auto sm:hidden"><x-site.mobile-menu /></div>
    </header>

    <main class="min-h-0 flex-1">
        <h1 class="sr-only">Denah {{ $building->name }}</h1>
        <x-denah.viewer :config="$denah" />
    </main>
</div>

{{-- Pengenalan 3 langkah, hanya tampil sekali --}}
<div x-data="onboarding" x-show="open" x-cloak class="fixed inset-0 z-[100] flex items-end justify-center bg-black/40 p-4 sm:items-center"
     role="dialog" aria-modal="true" aria-labelledby="onboarding-title" x-on:keydown.escape.window="finish()">
    <div class="w-full max-w-md rounded-lg border-2 border-ink bg-white p-6">
        <p class="text-sm font-bold text-brand tabular-nums" x-text="`Langkah ${step + 1} dari 3`"></p>
        <template x-for="(item, index) in steps" :key="index">
            <div x-show="step === index">
                <h2 id="onboarding-title" class="mt-1 text-[22px] font-extrabold text-ink" x-text="item.title"></h2>
                <p class="mt-2 text-[15px] text-gray-800" x-text="item.text"></p>
            </div>
        </template>
        <div class="mt-6 flex items-center justify-between gap-3">
            <button type="button" class="text-[15px] font-semibold text-gray-700 underline underline-offset-4 hover:text-ink" x-on:click="finish()">Lewati</button>
            <button type="button" class="rd-btn-primary" x-ref="next" x-on:click="next()" x-text="step < 2 ? 'Lanjut' : 'Mulai'"></button>
        </div>
    </div>
</div>
@endsection
