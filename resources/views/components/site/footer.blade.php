{{-- Padanan src/components/layout/Footer.tsx --}}
<footer class="bg-black text-white py-12 px-6">
    <div class="max-w-7xl mx-auto text-center">
        <h3 class="text-3xl font-bold mb-4">RENDARA</h3>
        <p class="text-white/80 mb-6">
            Platform pemetaan mitra rental mobil &amp; motor di sekitarmu
        </p>
        <nav class="mb-6 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm text-white/80" aria-label="Tautan footer">
            <a href="{{ route('map.index') }}" class="hover:text-white transition-colors">Peta Mitra</a>
            <a href="{{ route('vehicles.index') }}" class="hover:text-white transition-colors">Armada</a>
            <a href="{{ route('booking.status') }}" class="hover:text-white transition-colors">Cek Booking</a>
            <a href="https://wa.me/{{ config('rendara.contact.whatsapp') }}" target="_blank" rel="noopener noreferrer" class="hover:text-white transition-colors">WhatsApp</a>
            <a href="/admin" class="hover:text-white transition-colors">Portal Mitra</a>
        </nav>
        <p class="text-white/60 text-sm">
            &copy; {{ date('Y') }} Rendara. All rights reserved.
        </p>
    </div>
</footer>
