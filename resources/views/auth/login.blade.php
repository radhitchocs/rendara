@extends('layouts.app')

@section('title', 'Masuk — SIPinjam FIK')

@section('content')
<div class="mx-auto grid max-w-5xl gap-12 px-4 py-12 sm:px-6 md:grid-cols-[minmax(0,26rem)_1fr]">
    <div>
        <h1 class="text-[30px] font-extrabold leading-tight text-ink">Masuk</h1>
        <p class="mt-1 text-[15px] font-semibold text-brand">Sign in · akun kampus</p>

        <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5 border-t-[3px] border-ink pt-6">
            @csrf
            <div>
                <label for="email" class="rd-label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                       class="rd-input @error('email') border-red-700 @enderror" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email') <p class="rd-error" id="email-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="rd-label">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required class="rd-input">
            </div>
            <label class="flex items-center gap-2.5 text-[15px] text-gray-900">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded-sm border-gray-400 text-brand focus:ring-brand"> Ingat saya
            </label>
            <button type="submit" class="rd-btn-primary w-full py-3 text-[17px]">Masuk</button>
        </form>
        <p class="mt-5 text-[15px] text-gray-800">Laboran, TU, dan pimpinan diarahkan ke panel pengelola setelah masuk.</p>
    </div>

    @if (config('sipinjam.show_demo_accounts'))
        <aside class="md:pt-[5.5rem]">
            <h2 class="text-lg font-extrabold text-ink">Akun demo</h2>
            <p class="mt-1 text-[15px] text-gray-800">Kata sandi semua akun: <code class="rounded bg-gray-100 px-1.5 py-0.5 font-mono font-semibold text-ink">password</code>. Klik email untuk mengisi form.</p>
            <ul class="mt-4 divide-y divide-gray-300 border-y border-gray-300 text-[15px]">
                @foreach ([
                    'mahasiswa' => 'Mahasiswa', 'ormawa' => 'Ormawa / Himpunan', 'dosen' => 'Dosen',
                    'laboran' => 'Laboran Lab INSYDE (panel)', 'tu' => 'Tata Usaha (panel)', 'pimpinan' => 'Wakil Dekan II (panel)', 'superadmin' => 'Superadmin (panel)',
                ] as $local => $label)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                        <span class="font-semibold text-ink">{{ $label }}</span>
                        <button type="button" class="font-mono text-sm font-semibold text-brand underline-offset-4 hover:underline"
                                x-data x-on:click="document.getElementById('email').value='{{ $local }}@sipinjam.test'; document.getElementById('password').value='password'">{{ $local }}@sipinjam.test</button>
                    </li>
                @endforeach
            </ul>
        </aside>
    @endif
</div>
@endsection
