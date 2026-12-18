# Data yang belum diverifikasi lapangan

Semua baris berikut ditandai `is_verified = false` di database dan tampil dengan lencana/titik oranye "belum diverifikasi" di denah dan form. Setelah dicek, perbarui lewat panel admin atau **Import CSV** (baris hasil import otomatis ditandai terverifikasi).

## Asumsi dari papan denah Gedung Giri Santika II

| No | Asumsi | Dasar | Yang perlu dicek |
|---|---|---|---|
| 1 | **R. Kelas 107 = Fasilkom Lab** (satu ruang, tampil "Fasilkom Lab (R. 107)") | Papan menulis "Ruang Kelas 107", denah menulis "Fasilkom Lab" di posisi yang sama | Nama resmi & fungsi ruang |
| 2 | Ruang kecil di ujung Lt. 2 dekat Lab Solusi = **Musholla**, tidak dipinjamkan | Sudah dicek lapangan (sebelumnya tertulis "Ruang Teknisi Lab" karena tulisan denah kurang terbaca) | — |
| 3 | Nama lab mengikuti denah: **"Lab. Rekayasa dan Bisnis Digital"** (papan: "Laboratorium Bisnis Digital") | Denah lebih lengkap | Nama resmi |
| 4 | Area luas Lt. 3 antara R. Seminar dan tangga = **selasar**, tidak dipinjamkan | Denah tidak memberi label | Fungsi area |
| 5 | Judul denah Lt. 2 & 3 tertulis "Lantai 1" — dipakai label bahasa Inggris (Second/Third Floor) | Salah cetak papan | — |
| 6 | Orientasi: sisi atas denah = selatan (mengikuti kompas papan) | Kompas di papan | — |

## Pengelola & persetujuan

| Asumsi | Yang perlu dicek |
|---|---|
| Ruang kelas, R. Kelas MTI, dan R. Seminar dikelola **Tata Usaha FIK** | Siapa yang benar-benar mengatur peminjaman kelas |
| Tiap laboratorium dikelola **laborannya** (unit lab masing-masing) | Nama laboran/penanggung jawab |
| R. Seminar, kamera, laptop presentasi, VR headset butuh **2 tingkat** (pengelola → **Wakil Dekan II**) | Pejabat yang menyetujui tingkat 2 |

## Placeholder (nilai contoh, bukan data asli)

| Data | Nilai sekarang | Sumber data asli |
|---|---|---|
| Kapasitas ruang | Kelas 40, Kelas MTI 30, lab 40 (INSYDE 45), R. Seminar 120 | Hitung kursi / data sarpras |
| Fasilitas ruang | Proyektor, AC, papan tulis, Wi-Fi, stopkontak; lab + 40 komputer | Cek fisik |
| Jadwal kuliah | ±65% slot Senin–Jumat terisi, nama MK umum, **dosen dikosongkan** | Jadwal resmi prodi semester berjalan (import CSV) |
| Kalender akademik | Semester 7 Sep–31 Des 2026, UTS 26–30 Okt, UAS 14–24 Des, libur 25 Des | Kalender akademik resmi |
| Inventaris alat | 12 aset (proyektor, kamera, laptop, VR, …) dan 5 stok (HDMI, terminal, pointer, kursi lipat, Arduino) | Daftar inventaris TU/laboran |
| Akun demo | 9 akun `@sipinjam.test`, kata sandi `password` | Akun nyata — ganti/hapus di produksi |
| Data peminjaman demo | 12 skenario relatif terhadap tanggal seeding | Dihapus saat uji coba nyata dimulai |
