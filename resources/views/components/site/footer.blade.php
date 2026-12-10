<footer class="border-t border-gray-300 bg-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-5 text-sm text-gray-700 sm:px-6">
        <p><strong class="text-ink">SIPinjam FIK</strong> · {{ config('sipinjam.institution.name') }} {{ config('sipinjam.institution.university') }}</p>
        <nav class="flex flex-wrap gap-x-5 gap-y-1 font-semibold" aria-label="Tautan bawah">
            <a href="{{ route('guide') }}" class="hover:text-brand">Panduan</a>
            <a href="mailto:{{ config('sipinjam.contact.email') }}" class="hover:text-brand">{{ config('sipinjam.contact.unit') }}</a>
            <a href="/admin" class="hover:text-brand">Panel pengelola</a>
        </nav>
    </div>
</footer>
