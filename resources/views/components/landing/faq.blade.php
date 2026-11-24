{{-- FAQ ringkas (tidak ada padanan di wia-umkm; memakai gaya pil ListUmkmSection + accordion) --}}
@php
    $faqs = [
        ['q' => 'Apa syarat sewa mobil lepas kunci?', 'a' => 'Siapkan KTP (NIK 16 digit), SIM A yang masih berlaku, nomor WhatsApp aktif, dan alamat domisili. Dokumen asli dicocokkan mitra saat serah terima. Untuk sewa motor, SIM A tidak diperlukan.'],
        ['q' => 'Bagaimana cara bayarnya?', 'a' => 'Transfer langsung ke rekening resmi mitra rental yang tertera di halaman pembayaran, lalu unggah bukti transfer dalam 24 jam. Rendara tidak menampung dana dan tidak memotong komisi.'],
        ['q' => 'Bisa bentrok dengan penyewa lain?', 'a' => 'Tidak. Jadwal setiap unit dijaga oleh exclusion constraint PostgreSQL, sehingga dua booking pada unit dan tanggal yang beririsan otomatis ditolak.'],
        ['q' => 'Kalau telat mengembalikan?', 'a' => 'Denda dihitung otomatis 150% dari tarif harian per hari keterlambatan. Hubungi mitra lebih awal bila ingin memperpanjang sewa.'],
    ];
@endphp
<section id="faq" class="bg-white pb-16 md:pb-32 px-4" x-data="{ active: null }">
    <div class="max-w-5xl mx-auto">
        <h2 class="text-lg font-medium text-gray-700 mb-6" data-reveal style="--reveal-y: 20px; --reveal-duration: .6s">
            Masih bingung?
        </h2>
        <div class="space-y-4">
            @foreach ($faqs as $i => $faq)
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow"
                     data-reveal style="--reveal-y: 20px; --reveal-duration: .6s; --reveal-delay: {{ $i * 0.1 }}s">
                    <button type="button"
                            @click="active = active === {{ $i }} ? null : {{ $i }}"
                            :aria-expanded="active === {{ $i }}"
                            class="w-full flex items-center justify-between gap-4 px-6 py-4 text-left text-gray-800 font-medium">
                        <span>{{ $faq['q'] }}</span>
                        <x-lucide name="chevron-down" class="size-4 shrink-0 text-muted-foreground transition-transform duration-200" ::class="active === {{ $i }} && 'rotate-180'" />
                    </button>
                    <div class="rd-collapse" :data-open="active === {{ $i }}">
                        <div>
                            <p class="px-6 pb-5 text-gray-600 font-light leading-relaxed">{{ $faq['a'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
