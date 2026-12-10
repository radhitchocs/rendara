<footer class="border-t bg-ink py-10 px-6 text-white">
    <div class="mx-auto flex max-w-7xl flex-col gap-6 md:flex-row md:items-end md:justify-between">
        <div>
            <p class="text-2xl font-bold">SIPinjam <span class="text-brand">FIK</span></p>
            <p class="mt-1 max-w-md text-sm text-white/70">
                Sistem peminjaman ruang &amp; aset {{ config('sipinjam.institution.name') }} {{ config('sipinjam.institution.university') }}.
                Uji coba di Gedung Giri Santika II (FIK 2).
            </p>
        </div>
        <nav class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-white/80" aria-label="Tautan footer">
            <a href="{{ route('home') }}#denah" class="hover:text-white">Denah</a>
            <a href="{{ route('home') }}#cara-pinjam" class="hover:text-white">Cara pinjam</a>
            <a href="mailto:{{ config('sipinjam.contact.email') }}" class="hover:text-white">{{ config('sipinjam.contact.unit') }}</a>
            <a href="/admin" class="hover:text-white">Panel pengelola</a>
        </nav>
    </div>
    <p class="mx-auto mt-8 max-w-7xl text-xs text-white/50">&copy; {{ date('Y') }} SIPinjam FIK. Data ruang bertanda "belum diverifikasi" masih menunggu pengecekan lapangan.</p>
</footer>
