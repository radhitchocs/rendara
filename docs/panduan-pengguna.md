# Panduan Pengguna — SIPinjam FIK

Sistem Peminjaman Ruang & Aset Fakultas Ilmu Komputer UPN "Veteran" Jawa Timur. Uji coba: Gedung Giri Santika II (FIK 2).

- Situs peminjam: `/` (denah), `/masuk`, `/pengajuan`
- Panel pengelola: `/admin`

> Contoh tampilan beranda ada di `docs/screenshots/` (desktop 1440px & HP 390px).

## 1. Semua pengguna — membaca denah

Beranda adalah papan informasi gedung: kepala tipis dengan jam saat ini, panel kiri, denah di tengah, dan strip waktu di bawah denah. Panduan singkat juga ada di `/panduan`; pengenalan 3 langkah tampil sekali saat pertama membuka beranda.

1. **Lantai**: pilih di panel kiri (tombol bergaya lift, lantai 3 di atas). Angka "x/y kosong" = ruang bisa-dipinjam yang kosong pada jam terpilih. Di HP: tombol **Lt. 1 / Lt. 2 / Lt. 3** di atas denah.
2. **Waktu**: geser penanda merah di **strip waktu** (07.00–21.00, per 30 menit) atau klik batangnya; tinggi batang = kepadatan gedung pada slot itu. Ganti tanggal di kiri strip; **Sekarang** kembali ke waktu saat ini dan memperbarui tiap menit.
3. **Warna status** (juga legenda di panel kiri; klik untuk memfilter):
   - Putih berbingkai hijau tebal + titik hijau = kosong
   - Biru bergaris miring = sedang kuliah
   - Merah = dipinjam
   - Kuning berbingkai putus-putus = menunggu persetujuan
   - Abu gelap bersilang = perawatan
   - Abu muda = tidak bisa dipinjam (kantor, toilet, perpustakaan)
4. **Daftar ruang** di panel kiri menuliskan status lengkap, mis. "Kosong sampai 13.00" atau "Kuliah: Basis Data – s/d 12.00". Di HP buka lewat tombol **Daftar ruang**.
5. **Klik ruang** (atau Tab lalu Enter) untuk panel detail di kanan: kapasitas, pengelola, alur persetujuan, fasilitas, alat, jadwal hari itu sebagai blok 07.00–21.00, dan tombol **Ajukan peminjaman**. Di HP panel tampil dari bawah layar. Data yang belum diverifikasi lapangan diberi catatan di panel ini.
6. **Filter ruang**: kapasitas minimal, jenis, dan fasilitas; ruang yang tidak cocok diredupkan.
7. Perbesar/perkecil dengan tombol **+ / −** di pojok denah, geser dengan seret (atau gulir samping di HP), atau cubit di HP.

## 2. Peminjam (mahasiswa, ormawa, dosen)

### Masuk
**Masuk** di pojok kanan atas → email & kata sandi kampus.

### Mengajukan peminjaman
1. Dari panel ruang di denah klik **Ajukan peminjaman** (ruang & jam terisi otomatis), atau menu **Ajukan**.
2. **Waktu**: tanggal, jam mulai, jam selesai.
3. **Ruang & alat**: pilih ruang (bisa dicari), lalu centang alat ber-nomor seri dan/atau isi jumlah alat berjumlah. Satu pengajuan hanya untuk **satu unit pengelola**; daftar alat menyesuaikan ruang yang dipilih.
4. **Kegiatan**: tujuan, jumlah peserta (tidak boleh melebihi kapasitas), keterangan. **Ormawa** wajib mengisi nama organisasi dan mengunggah **surat permohonan** (PDF/JPG/PNG, maks 2 MB).
5. Kotak **Ketersediaan** di kanan memeriksa otomatis:
   - Hijau = tersedia → **Kirim pengajuan**.
   - Merah = bentrok/stok kurang, beserta **jam kosong terdekat** dan **ruang serupa yang kosong** (klik untuk memakai), atau **Masuk daftar tunggu**.
6. Keputusan akhir tetap oleh database; bila slot diambil orang lain sesaat sebelum dikirim, form menampilkan alasannya.

### Memantau pengajuan
Menu **Pengajuan saya**: status sebagai tahapan (diajukan → pengelola → Wakil Dekan II bila perlu → disetujui → dipinjam → selesai), riwayat persetujuan, serah-terima, poin sanksi, dan status akun. Pengajuan yang belum dipinjam bisa **dibatalkan**. Daftar tunggu naik otomatis bila slot dilepas.

### Sanksi
Terlambat mengembalikan (> 15 menit) **+3 poin**, kerusakan **+5 poin**. Total **10 poin dalam 90 hari** = akun diblokir 30 hari (pengajuan baru ditolak).

## 3. Laboran & Tata Usaha (pengelola unit)

1. **Dasbor**: antrean persetujuan Anda, peminjaman hari ini, keterlambatan, perawatan aktif, mini denah.
2. **Antrean persetujuan**: **Setujui** / **Tolak** (alasan wajib). **Proses berikutnya** mengambil pengajuan terlama yang tidak sedang diproses approver lain.
3. **Peminjaman** (tab Aktif, Menunggu, Sedang dipinjam, Daftar tunggu, Riwayat):
   - **Serah-terima** saat barang/kunci diambil: checklist kondisi + foto.
   - **Pengembalian**: checklist, tandai **Ada kerusakan** bila perlu, foto. Keterlambatan & poin sanksi dihitung otomatis.
   - **Batalkan** dengan alasan; slot dilepas ke antrean.
   - **Surat permohonan** untuk pengajuan ormawa.
4. **Perawatan**: jadwalkan perawatan ruang/aset (ikut mengunci jadwal; ditolak bila bentrok dengan pemakaian).
5. **Ruang & Aset / Stok / Jadwal kuliah**: ubah data unit Anda; **Import CSV** (unduh contoh CSV dari dialog import) untuk data hasil verifikasi lapangan.
6. **Denah gedung** dan **Laporan** tersedia di panel. Data yang tampil otomatis hanya milik unit Anda.

## 4. Pimpinan (Wakil Dekan II)

- **Antrean persetujuan** berisi persetujuan **tingkat 2** (R. Seminar & alat bernilai tinggi) setelah pengelola menyetujui tingkat 1.
- Melihat seluruh unit, **Laporan**, dan **Audit log**.

## 5. Superadmin

Mengelola gedung, lantai (denah JSON), unit, pengguna & peran, kalender akademik, serta seluruh data. Membuka blokir akun: kosongkan **Diblokir sampai** di menu Pengguna.

## 6. Laporan

Menu **Laporan** → pilih tab:

| Laporan | Isi |
|---|---|
| Utilisasi Ruang | Jam kuliah/dipinjam/perawatan per ruang, utilisasi %, peringkat, jam puncak |
| Heatmap Utilisasi | Rata-rata % ruang terpakai per jam × hari |
| Permintaan vs Stok Alat | Permintaan, puncak pemakaian, hari penuh, rekomendasi pengadaan |
| Lama Persetujuan | Rata-rata, median, P90 per unit & tingkat, rasio ditolak |
| Keterlambatan & Kerusakan | Per peminjam: pengembalian, terlambat, rusak, poin, status blokir |
| Biaya Perawatan | Per bulan per ruang/aset, jam tidak terpakai, biaya kumulatif |
| Rekap Peminjaman | Per unit & peminjam dengan subtotal dan total |

Atur periode & unit → **Lihat PDF** / **Lihat Excel** (pratinjau) → **Unduh**. **Perbarui data** menyegarkan materialized view (juga otomatis lewat cron).

## Akun demo (kata sandi `password`)

| Peran | Email |
|---|---|
| Mahasiswa | `mahasiswa@sipinjam.test`, `mahasiswa2@sipinjam.test` (punya 8 poin sanksi) |
| Ormawa | `ormawa@sipinjam.test` |
| Dosen | `dosen@sipinjam.test` |
| Laboran | `laboran@sipinjam.test` (Lab INSYDE), `laboran.sainsdata@sipinjam.test` |
| Tata Usaha | `tu@sipinjam.test` |
| Pimpinan | `pimpinan@sipinjam.test` |
| Superadmin | `superadmin@sipinjam.test` |

## Tangkapan layar (untuk lampiran HKI)

Disarankan diambil dari URL produksi: beranda + denah tiap lantai, panel detail ruang, form pengajuan (tersedia & bentrok dengan alternatif), pengajuan saya, dasbor pengelola, antrean persetujuan, detail peminjaman (serah-terima), denah di panel, dan satu laporan (PDF & Excel).
