# Spesifikasi Visual Acuan — `code/wia-umkm`

Diekstrak langsung dari kode sumber wia-umkm (commit `3955a79`), bukan dari tebakan visual.
Setiap nilai di bawah menunjuk file sumbernya agar mudah dibandingkan dengan port Blade di Rendara.

---

## 1. Library & Style Peta

| Aspek | Nilai di wia-umkm | Sumber |
|---|---|---|
| Library | **OpenLayers `ol` 10.7.0** (bukan Leaflet; `leaflet`/`react-leaflet` terpasang tapi hanya dipakai `MapLocationPicker` di form registrasi) | `package.json`, `src/components/map/MapUmkm.tsx` |
| Tile | **Raster** XYZ PNG — Thunderforest **Atlas**: `https://tile.thunderforest.com/atlas/{z}/{x}/{y}.png?apikey=…` | `MapUmkm.tsx` |
| Kunci | `NEXT_PUBLIC_THUNDERFOREST_API_KEY` (wajib; tanpa kunci peta tidak dibuat dan `console.error`) | `MapUmkm.tsx` |
| Pusat awal | `[112.7521, -7.2575]` (lon, lat — Surabaya) | `SURABAYA_CENTER` |
| Zoom awal / min / maks | `12` / `10` / `18` (batas hanya ditegakkan di tombol zoom & setelah "locate") | `INITIAL_ZOOM`, `MIN_ZOOM`, `MAX_ZOOM` |
| Kontrol bawaan | `defaults({ zoom: false })` → hanya `Rotate` + `Attribution` (atribusi kosong karena source XYZ tidak diberi `attributions`) | `MapUmkm.tsx` |
| Latar kontainer saat tile belum tampil | `#E9E9EC` | `MapSection.tsx` |
| State persist | zustand `persist` → `localStorage['map-storage']` (center, zoom, filter, query, sidebar, overlay) | `src/store/mapStore.ts` |

### Animasi kamera (`moveToUmkm` / klik marker)
1. Hitung **safe zone** (px dari tepi peta):
   - `< 768`: `{top:80, bottom:200, left:20, right:20}`
   - `768–1023`: `{top:100, bottom:100, left:400, right:80}`
   - `≥ 1024`: `{top:100, bottom:100, left:600, right:80}`
2. Titik target = tengah horizontal safe zone; vertikal = tengah + 20% tinggi safe zone (marker sedikit di bawah tengah agar popover muat di atasnya).
3. `view.animate({ center: panTarget, duration: 600 })` lalu `view.animate({ anchor: safeCenterCoord, zoom: max(zoom,16), duration: 900 })`. Easing bawaan OL (`inAndOut`).
4. Klik area kosong peta → tutup popover, batalkan pilihan.

### "Locate" (tombol crosshair / "Tampilkan UMKM Terdekat")
`view.fit(extent semua marker, { padding: [top,right,bottom,left] safe zone, maxZoom: 15, duration: 1000 })`, tutup popover, buka sidebar (pertama kali dibuka setelah 1300 ms).
Catatan: walau namanya "terdekat", wia **tidak** memakai geolocation — hanya fit ke semua marker.

### Zoom +/-
`view.animate({ zoom: z±1 (clamp 10..18), duration: 250 })`; tombol `opacity-50` saat di batas.

---

## 2. Pin / Marker

| Aspek | Nilai | Sumber |
|---|---|---|
| Aset | SVG 92×116, tetes (`path` teardrop) + drop-shadow filter (`dy=4`, `stdDeviation=2`, alpha 0.25) | `public/icon/*.svg` |
| Glyph | Ikon garis **hitam** (`stroke="black"`, `stroke-width=4`, round cap/join), diputar ±12° | `public/icon/*.svg` |
| Warna per kategori | Makanan `#FF6B35`, Minuman `#0EA5E9`, Jasa `#3B82F6`, Kesehatan `#10B981`, Pendidikan `#6366F1` | SVG `fill`, `useUmkmUtils.getCategoryColor` |
| Render | `ol/style/Icon` `anchor:[0.5,1]`, **scale 0.35** (≈32×41 px) | `MapMarkers.tsx` |
| Terpilih | Wiggle 600 ms: `rot = sin(p·7π)·(π/12)·(1−p)` + scale 0.35→**0.5** ease-out-cubic | `useMapAnimations.ts` |
| Batal pilih | Scale →0.35, 300 ms ease-out-cubic | `useMapAnimations.ts` |
| Hover | Kursor `pointer` jika ada fitur di piksel; tanpa perubahan visual | `MapUmkm.tsx` |
| Clustering | **Tidak ada** | — |
| Z-order | Urutan penambahan fitur (tanpa `zIndex`) | — |

---

## 3. Design Token

### Font
- Body: **Montserrat** variabel 100–900 (`@font-face` lokal TTF + `@import` Google Fonts), fallback `-apple-system, BlinkMacSystemFont, system-ui, sans-serif`. Geist hanya di-set sebagai CSS var dan **tertimpa** oleh `body { font-family: Montserrat }`. (`globals.css`)
- Antialiasing: `antialiased` di `<body>`.
- Skala ketik dipakai: `text-xs` 12/16, `text-sm` 14/20, `text-base` 16/24, `text-lg` 18/28, `text-xl` 20/28, `text-2xl` 24/32, `text-3xl` 30/36, `text-4xl` 36/40, `text-5xl` 48/1, `text-6xl` 60/1, `text-8xl` 96/1 (default Tailwind v4). Tanpa letter-spacing kustom.

### Warna (shadcn "neutral", OKLCH)
| Token | Nilai |
|---|---|
| `--background` / `--card` / `--popover` | `oklch(1 0 0)` |
| `--foreground` | `oklch(0.145 0 0)` |
| `--primary` | `oklch(0.205 0 0)` (hampir hitam) |
| `--primary-foreground` | `oklch(0.985 0 0)` |
| `--secondary` / `--muted` / `--accent` | `oklch(0.97 0 0)` |
| `--muted-foreground` | `oklch(0.556 0 0)` |
| `--destructive` | `oklch(0.577 0.245 27.325)` |
| `--border` / `--input` | `oklch(0.922 0 0)` |
| `--ring` | `oklch(0.708 0 0)` |
| Kontainer peta | `#E9E9EC` |
| Popover peta | `#faf4f2`, badge kategori popover `#babfd2` |
| CTA hitam | `bg-black`, hover `bg-gray-700` / `hover:bg-black` |
| Status Buka | Badge `border-green-500 bg-green-100 text-black` + titik `bg-green-500` dengan `animate-ping bg-green-400` |
| Status Tutup | Badge `bg-red-100 text-black`; teks jam `text-red-600` / belum buka `text-orange-600` |
| WhatsApp | `bg-green-500 border-green-500 text-black hover:bg-green-400` |
| Teks sekunder | `text-gray-600`, `text-gray-700`, `text-gray-500` |

### Radius
`--radius: 0.625rem` → `sm 6px`, `md 8px`, `lg 10px`, `xl 14px`. Komponen memakai juga `rounded-2xl` (16px), `rounded-3xl` (24px), `rounded-4xl` (32px, kontainer peta), `rounded-t-[64px]` (section peta), `rounded-full` (chip, search, tombol CTA).

### Bayangan
`shadow-sm` (search, list pill), `shadow-md` (kontrol peta, kontainer peta, foto), `shadow-lg` (popover, CTA), `shadow-xl` (hover CTA), `shadow-2xl` (sidebar, foto hero/about), `drop-shadow-md`/`drop-shadow-sm` (kartu overlay).

### Z-index (dalam kontainer peta)
search/fullscreen `50` · popover `60` · backdrop bottom sheet `65` · sidebar/sheet `70` · kontrol `80` · overlay awal `90` · kontainer fullscreen `100`.

### Breakpoint
Default Tailwind: `sm 640`, `md 768`, `lg 1024`. Logika JS: mobile `< 768`, tablet `768–1023`, desktop `≥ 1024`.

---

## 4. Komponen Halaman Peta (`MapSection.tsx` dan turunannya)

### Kontainer
- Section: `w-full bg-white rounded-t-[64px] relative`; inner `mx-auto px-6 py-8`.
- Box: `overflow-hidden isolate bg-[#E9E9EC] w-full relative rounded-4xl shadow-md h-[90vh] max-h-[800px]`.
- **Layar penuh**: box diubah `fixed z-[100]`, animasi `top/left/width/height/border-radius` dari rect awal → `0/0/100vw/100vh/0`, `transition: all 0.8s cubic-bezier(0.65,0,0.35,1)`, `body{overflow:hidden}`; konten peta `opacity .95` selama transisi; search & tombol fullscreen `opacity 0` selama transisi.

### Overlay awal (sebelum peta "diaktifkan")
- `absolute inset-0 z-[90] flex items-center justify-center backdrop-blur-sm`; peta di belakang `filter: blur(8px)` + `pointer-events:none`.
- Kartu: `text-center bg-white space-y-6 p-10 w-90 rounded-4xl drop-shadow-md`; ikon `MapPin` 36px stroke 1; teks `text-sm font-semibold` "Cari atau klik tombol untuk / melihat UMKM di peta".
- Input kapsul: `bg-white/90 backdrop-blur-md px-6 py-4 rounded-full drop-shadow-sm gap-3` + ikon Search 20px, placeholder "Cari ayam geprek...", `text-xs placeholder:text-gray-600`. Mengetik → langsung buka peta (search terisi). Enter → buka.
- Tombol: `bg-black hover:bg-gray-700 w-full text-white text-xs px-6 py-4 rounded-full transition-all duration-300 hover:scale-102 active:scale-95 flex items-center gap-3` + ikon `Locate` 20px, "Tampilkan UMKM Terdekat".

### Search + chip (kiri atas)
- Wrapper: `absolute top-2 left-2 sm:top-4 sm:left-7 z-[50] w-[calc(100%-1rem)] sm:w-auto`; `flex flex-col sm:flex-row gap-2 sm:gap-3`.
- Kapsul: `bg-white/90 backdrop-blur-md rounded-full shadow-sm px-3 py-2`; ikon Search 18 (sm 20) `mr-2`; input `text-xs sm:text-sm placeholder:text-gray-600`; placeholder "Cari UMKM, cari ayam geprek..."; tombol clear `X` 16 `ml-2 hover:bg-gray-200 rounded-full p-1` (tampil saat ada teks).
- Chip: `px-3 sm:px-5 py-0.5 border border-black rounded-full text-xs sm:text-sm transition-all duration-200 ease-in-out active:scale-97 active:translate-y-0.5`.
  - Nonaktif: `text-black bg-white/80 backdrop-blur-md hover:bg-white hover:shadow-sm`.
  - Aktif: warna kategori + `text-white hover:shadow-md hover:brightness-95`, ikon `X` 12px muncul (lebar 0→12px, opacity 0→1, 300 ms).
  - Multi-select (toggle), filter **OR** antar kategori. Tidak ada chip "Semua"; tombol bulat `w-7 h-7 sm:w-8 sm:h-8 border-black hover:bg-black hover:text-white` "Hapus Filter" muncul bila ≥1 chip aktif.
- Pencarian: **tanpa debounce**, filter client-side (`name`, `category`, `shortDescription`, `description`, `address`, case-insensitive).

### Panel daftar (desktop ≥ 1024)
- `absolute left-4 md:left-10 top-16 h-[calc(94%-5rem)] w-full max-w-[450px] bg-white shadow-2xl rounded-2xl flex flex-col overflow-hidden border border-gray-200 z-[70]`.
- Masuk: spring (`damping 30, stiffness 250`) dari `x:-450, opacity:0`; hanya saat baru dibuka.
- Header: `border-b px-4 py-2 flex items-baseline`; "Daftar UMKM" `text-xl font-bold`; "N UMKM ditemukan" `text-sm ml-2` (pop-in scale 0→1, delay 200 ms). Tombol tutup `absolute top-3 right-3 w-8 h-8 rounded-full hover:bg-gray-100`, ikon X 18 `text-gray-600 group-hover:text-gray-900`.
- Isi: accordion single-collapsible; trigger `hover:bg-gray-50 active:bg-gray-100 data-[state=open]:bg-gray-50`, chevron `size-4 translate-y-2 -translate-x-6 text-muted-foreground`, rotasi 180° saat terbuka (200 ms). Animasi konten: `accordion-down/up` 200 ms ease-out (tw-animate-css).
- Pilih item = `selectedUmkmId` → peta terbang ke marker + popover; item ter-scroll ke atas (delay 350 ms, smooth).

### Item daftar (`UmkmListItem`)
- `px-6 py-4`, `flex items-stretch gap-4`.
- Thumbnail (disembunyikan saat terbuka): `w-16 h-16 rounded-2xl overflow-hidden shadow-md border border-gray-200`.
- Nama: `text-lg font-semibold` (terbuka: `text-xl font-bold`), `leading-tight truncate text-gray-900`.
- Badge kategori: `h-6 px-2 text-xs text-black rounded-md gap-1.5` + warna kategori, ikon 20px `rotate-12` (tegak saat terbuka).
- Baris bawah: rating + `$$$$` (`text-xs`), badge status `absolute left-66` (terbuka `left-86`).

### Detail (`UmkmDetailContent`, isi accordion)
- `border-t bg-gradient-to-b from-gray-50 to-white px-6 py-4 space-y-4`, masuk `opacity 0,y -10 → 1,0` 300 ms delay 100 ms. Konten `pr-10`.
- Foto: `aspect-video rounded-xl shadow-md overflow-hidden` (scale .9→1, 300 ms).
- Deskripsi `text-sm leading-relaxed`.
- Alamat: tautan Google Maps dir, `MapPin` 18px + teks + `ArrowUpRight` 16px; tooltip kanan "Arahkan dengan Google Maps".
- Jam: trigger `Clock` 16 + `hari status` + `ChevronsUpDown` (rotasi 180°); panel `pl-7 pt-2 space-y-2 text-sm`, hari ini `font-medium`, lainnya `text-gray-600`; animasi tinggi 300 ms ease-out, baris stagger 30 ms.
- Aksi: tombol WA hijau (`h-8 rounded-md`, ikon Phone + nomor 08…) + tombol ikon Instagram `border-2 border-black bg-white shadow-md`; lalu tombol penuh `bg-black shadow-md h-8` "Lihat Selengkapnya" + ikon `Undo rotate-150`.

### Bottom sheet (< 1024)
- `absolute bottom-0 left-0 right-0 bg-white rounded-t-3xl shadow-2xl border-t border-gray-200 z-[70]`; tablet `max-w-2xl mx-auto`.
- Snap: **collapsed 200 px**, **expanded 65% vh**, **full 92% vh**. Default collapsed; expanded bila ada pilihan.
- Drag vertikal: velocity > 500 px/s atau offset > 100 px → pindah satu tingkat; spring `damping 30, stiffness 300, mass .8`.
- Handle `w-12 h-1.5 bg-gray-300 rounded-full` (tablet `w-16`), `pt-3 pb-2`.
- Backdrop `absolute inset-0 bg-black/30 z-[65]` (fade 200 ms) saat expanded/full; klik → collapsed.

### Popover di atas pin (`MapPopover`)
- Posisi: piksel marker; desktop `translate(-50%, calc(-100% - 74px))`, mobile `translate(-50%, 20px)` (di bawah pin, tanpa panah). Disembunyikan bila marker keluar viewport. Diperbarui pada `change:center`/`change:resolution`.
- Kartu: `w-[280px] sm:w-[320px] bg-[#faf4f2] px-3 sm:px-4 rounded-2xl shadow-lg border border-gray-200 text-xs`; panah `w-6 h-6 rotate-45 -bottom-2` sewarna.
- Tutup: `absolute top-2 right-2 w-6 h-6 sm:w-7 sm:h-7 bg-white rounded-full hover:shadow-md`, X stroke 1.
- Judul `font-semibold text-sm sm:text-base mb-1 pr-8 line-clamp-2`; alamat `text-xs sm:text-sm line-clamp-2 mb-2`.
- Badge kategori `rounded-2xl bg-[#babfd2] px-2 sm:px-3 py-0.5 sm:py-1 gap-2 sm:gap-3`; badge rating `bg-white rounded-2xl`.
- `Separator bg-black` (1px); baris pil `bg-gray-50 rounded-2xl px-2 py-1 hover:shadow-md gap-1.5 sm:gap-2.5` (telepon/WA, Arahkan, Instagram).
- Tautan `underline text-xs sm:text-sm` "Lihat Lebih Detail", `pt-2 sm:pt-3 pb-2`, tengah.

### Kontrol peta (kanan bawah)
- `absolute bottom-4 right-4 sm:bottom-9 sm:right-9 z-[80] flex flex-col gap-2`.
- Tombol: `w-10 h-10 sm:w-[26px] sm:h-[26px] bg-white shadow-md hover:bg-gray-100 rounded-md sm:rounded-none`, ikon lucide stroke 1 (absolut) 18 / 20 px: `Locate`, `Plus`, `Minus`. Tooltip kiri: "Tampilkan UMKM", "Perbesar", "Perkecil" (tooltip `bg-foreground text-background rounded-md px-3 py-1.5 text-xs`, delay 0).

### Tombol layar penuh (kiri bawah)
`absolute bottom-4 z-[50] bg-black/70 text-white px-3 py-1.5 sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm gap-2 hover:bg-black transition-all duration-300`; desktop `left-4 sm:left-10`, mobile `left-4 right-4 justify-center`. Ikon `Fullscreen`/`Minimize` 16px; label "Layar Penuh" / "Keluar Fullscreen".

### State kosong
`p-12 text-center`, lingkaran `w-24 h-24 bg-gray-100 rounded-full` + ikon `Store` 40px `text-gray-400`; "Tidak ada UMKM yang sesuai" `text-gray-600 font-medium`; "Coba ubah kata kunci atau filter kategori" `text-sm text-gray-500 mt-2`.

### Loading
Tidak ada skeleton di peta (data JSON statis). Halaman detail: spinner `h-12 w-12 border-b-2 border-gray-900 animate-spin` + "Memuat data UMKM...". Primitive `Skeleton` = `bg-accent animate-pulse rounded-md`.

---

## 5. Landing (`src/app/page.tsx`)

Seluruh halaman di dalam `ScrollArea h-screen`; **tidak ada navbar**. Urutan:

1. **Hero** — `min-h-screen bg-white md:pt-32`, `max-w-7xl px-2 md:px-6 space-y-20`. Wordmark `text-8xl font-bold` + ikon 64px; grid 4 kolom: kiri (col-span-2) `space-y-40` berisi wordmark, tiga kata `text-5xl font-light text-gray-700 text-right` ("cari." "jelajahi." "temukan."), subjudul `text-2xl font-light text-gray-600 text-right`; kanan (col-span-2) foto `aspect-square rounded-3xl shadow-2xl`. Kalimat penutup tengah `text-2xl font-light text-gray-600`. Mobile: wordmark `text-6xl` di tengah, foto meluber kanan (`-mr-40 w-[150%]`).
   Animasi: stagger 0.2 s (delay 0.3), item `y:30→0` 0.8 s ease-out; kata `x:-20→0` stagger 0.1 s; foto `scale .8 rot -5 → 1/0` 1 s; ikon `scale .5 rot -180 → 1/0` 1 s delay 0.5.
2. **About** — `min-h-screen bg-gradient-to-b from-white via-gray-50 to-white py-20 md:py-32`; judul `text-4xl md:text-6xl font-bold text-gray-900` + sub `text-lg md:text-xl text-gray-600 font-light max-w-2xl`; 3 baris fitur zig-zag (`grid md:grid-cols-2 gap-8 md:gap-12`, `space-y-24 md:space-y-32`), judul `text-3xl md:text-4xl font-bold`, deskripsi `text-lg md:text-xl font-light text-gray-600 leading-relaxed`, foto `aspect-[4/3] rounded-3xl shadow-2xl` (hover scale 1.05 rot ±2). Baris ke-3 = ajakan daftar dengan tombol `px-8 py-4 bg-black text-white text-lg font-medium rounded-full shadow-lg`. Penutup tombol `w-60` "Cari UMKM" + ikon pin → scroll ke peta. Animasi muncul saat terlihat (`y:60→0`, 0.8 s).
3. **Peta** — lihat §4.
4. **Daftar** — `min-h-screen bg-white py-16 md:py-32 px-4`, `max-w-5xl`; judul kecil `text-lg font-medium text-gray-700 mb-6` "Ada apa aja sih di sekitarku ?"; baris pil `bg-white rounded-full px-6 py-4 shadow-sm border border-gray-100 hover:shadow-md`, avatar `w-12 h-12 rounded-full`, nama `text-gray-800 font-medium`, badge kategori `h-5`, deskripsi `text-gray-500 text-sm`, kanan rating. Tombol `bg-black text-white rounded-full px-8 py-4 shadow-lg` + ikon Plus (rotasi 90° saat hover). Stagger 0.1 s, `y:20→0`.
5. **Footer** — `bg-black text-white py-12 px-6 text-center`; wordmark `text-3xl font-bold mb-4`; tagline `text-white/80 mb-6`; hak cipta `text-white/60 text-sm`.

Copywriting: huruf kecil, kalimat pendek, sapaan santai ("Ada apa aja sih di sekitarku ?", "cari. jelajahi. temukan.").

### Halaman detail `/[slug]`
Nav `sticky top-0 z-50 border-b bg-white/95 backdrop-blur-sm` ("Kembali" kiri, "Bagikan" kapsul `bg-gray-100` kanan); `container max-w-6xl px-6 py-8`; galeri/foto `rounded-2xl`; grid `lg:grid-cols-3 gap-8`; judul `text-4xl lg:text-5xl font-bold`; jam operasional baris `rounded-lg px-4 py-3`, hari ini `bg-gray-900 text-white`; kartu kontak `sticky top-24 shadow-lg` dengan tombol `rounded-xl px-5 py-4` (WA `bg-green-500`); tombol arah `rounded-xl bg-gray-900`. Toast "Link berhasil disalin!" `rounded-full bg-gray-900` bawah tengah.

---

## 6. Perilaku & Aksesibilitas
- Sinkron daftar↔marker: satu sumber `selectedId`; klik marker → buka sidebar + expand item; klik item → fly + popover.
- Menutup popover membatalkan pilihan (item accordion tetap terbuka di wia — perilaku asli).
- `pointermove` mengubah kursor; `movestart` mereset skala marker terpilih (kecuali saat animasi).
- Resize: `getSafeZone` dan mode perangkat dihitung ulang; popover reposisi (`resize` + 10 ms).
- Aksesibilitas acuan: `aria-label` pada tombol kontrol ("Show UMKMs", "Zoom in", "Zoom out", "Tutup sidebar", "Close"); radix accordion memberi `aria-expanded`; tidak ada pintasan keyboard khusus. Chip & search tidak punya label.

---

## 7. Temuan Perbedaan Rendara (sebelum perbaikan) & Rencana

| Area | Rendara sebelum | wia-umkm | Rencana |
|---|---|---|---|
| Library peta | Leaflet 1.9.4 | OpenLayers 10.7.0 | **Ganti ke `ol@10.7.0`**, hapus Leaflet |
| Tile | OSM standard | Thunderforest Atlas (raster) | Atlas via `THUNDERFOREST_API_KEY` (env runtime, bukan Vite build). Tanpa kunci → fallback OSM standard + atribusi, tanpa error console |
| Atribusi | OSM | tidak ada (pelanggaran ToS) | Tampilkan "Maps © Thunderforest, Data © OpenStreetMap contributors" via `ol/control/Attribution` |
| Font | Plus Jakarta Sans (Google CDN) | Montserrat variabel | Montserrat variabel self-hosted (`@fontsource-variable/montserrat`, woff2) |
| Warna primer | Amber `#F59E0B` + navy | Neutral hitam `oklch(.205 0 0)` | Token shadcn neutral di `@theme`, satu sumber di `resources/css/app.css` |
| Landing | Hero gelap + form tanggal, banner, 6 section | Hero putih, About zig-zag, Peta, Daftar pil, Footer hitam | Port struktur wia; konten rental. FAQ ringkas disisipkan setelah daftar (diminta brief) |
| Peta | Halaman terpisah, sidebar statis kiri, popup Leaflet | Kontainer membulat, overlay awal, search+chip, sidebar mengambang, popover kustom, bottom sheet, layar penuh | Port komponen 1:1 ke `x-map.*` + `resources/js/map/*` |
| Pin | 36×46 teardrop rendara | 92×116 @0.35, glyph hitam | Pakai bentuk & filter wia, glyph mobil/motor/gabungan |
| Navbar | Sticky gelap + floating WA | Tidak ada di landing; nav detail putih | Landing tanpa navbar; halaman turunan pakai nav detail wia |
| Aset | `partner-placeholder.svg` 404 | — | Tambah placeholder SVG |
