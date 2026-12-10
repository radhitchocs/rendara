@extends('layouts.app')

@section('title', 'Masuk — SIPinjam FIK')

@section('content')
<div class="mx-auto grid max-w-5xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-2 md:items-start">
    <div class="rd-card p-6 sm:p-8">
        <h1 class="text-2xl font-bold text-ink">Masuk</h1>
        <p class="mt-1 text-sm text-gray-600">Gunakan akun kampus untuk mengajukan dan memantau peminjaman.</p>

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="rd-label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                       class="rd-input @error('email') border-red-500 @enderror">
                @error('email') <p class="rd-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="rd-label">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required class="rd-input">
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-600">
                <input type="checkbox" name="remember" value="1" class="rounded border-gray-300 text-brand focus:ring-brand"> Ingat saya
            </label>
            <button type="submit" class="rd-btn-primary w-full"><x-lucide name="log-in" /> Masuk</button>
        </form>
        <p class="mt-4 text-xs text-gray-500">Pengelola (laboran, TU, pimpinan) diarahkan ke panel admin setelah masuk.</p>
    </div>

    @if (config('sipinjam.show_demo_accounts'))
        <aside class="rounded-3xl border border-dashed border-gray-300 p-6 text-sm">
            <h2 class="font-semibold text-ink">Akun demo (kata sandi: <code>password</code>)</h2>
            <ul class="mt-3 space-y-2 text-gray-600">
                @foreach ([
                    'mahasiswa' => 'Mahasiswa', 'ormawa' => 'Ormawa / Himpunan', 'dosen' => 'Dosen',
                    'laboran' => 'Laboran Lab INSYDE (panel)', 'tu' => 'Tata Usaha (panel)', 'pimpinan' => 'Wakil Dekan II (panel)', 'superadmin' => 'Superadmin (panel)',
                ] as $local => $label)
                    <li class="flex flex-wrap justify-between gap-2">
                        <span>{{ $label }}</span>
                        <button type="button" class="font-mono text-xs text-brand hover:underline"
                                x-data x-on:click="document.getElementById('email').value='{{ $local }}@sipinjam.test'; document.getElementById('password').value='password'">{{ $local }}@sipinjam.test</button>
                    </li>
                @endforeach
            </ul>
        </aside>
    @endif
</div>
@endsection
