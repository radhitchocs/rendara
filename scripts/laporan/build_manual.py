"""Manual book SIPinjam FIK (.docx) — format mengikuti contoh dosen (Akses, Menu/URL, Tujuan, Langkah, Hasil),
gaya dokumen sama dengan laporan (Times New Roman 12, rata kanan-kiri, spasi 1,5)."""
import json
import os
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).parent))
from docxlib import Doc  # noqa: E402

REPO = Path(__file__).resolve().parents[2]
L = REPO / 'docs/screenshots/laporan'
M = REPO / 'docs/screenshots/manual'
OUT = REPO / 'docs/manual-book/Manual_Book_SIPinjam_FIK.docx'
SITE = 'https://sipinjam-fik.vercel.app'

d = Doc()
fig = [0]


def gambar(path, caption, alt, width=14.0):
    fig[0] += 1
    d.image(str(path), width, f'Gambar {fig[0]}. {caption}', alt)


def blok(akses, url, tujuan, langkah, hasil=None, catatan=None):
    d.bullets([f'**Akses:** {akses}'])
    d.bullets([f'**Menu/URL:** {url}'], align='left')
    d.bullets([f'**Tujuan:** {tujuan}', '**Langkah:**'])
    d.bullets(langkah, ordered=True)
    rest = []
    if hasil:
        rest.append(f'**Hasil:** {hasil}')
    if catatan:
        rest.append(f'**Catatan:** {catatan}')
    if rest:
        d.bullets(rest)


# ================================================================ Sampul
d.blank(3)
d.p('BUKU PETUNJUK PENGGUNAAN', style='Title')
d.blank(1)
d.p('**Aplikasi SIPinjam FIK**', align='center', indent=False)
d.p('**Sistem Peminjaman Ruang dan Aset Fakultas Ilmu Komputer**', align='center', indent=False)
d.p('Uji coba: Gedung Giri Santika II (FIK 2)', align='center', indent=False)
d.blank(2)
d.p('Disusun Oleh: **Kelompok 7**', align='center', indent=False)
for name, npm in [('Bayu Samudro', '25081010099'), ('Agus Bayu Saputra', '25081010065'), ('Muhammad Baqir', '25081010035'), ('Dimas Nurul Yaqin', '25081010110'), ('Radith Pribadi Tegar', '25081010124'), ('Ega Putra Firmansyah', '25081010146'), ('Feivel Timithy Lengkong', '25081010345')]:
    d.p(f'{name} (NPM: {npm})', align='center', indent=False)
d.blank(1)
d.p('Dosen Pengampu: [Nama Dosen]', align='center', indent=False)
d.blank(2)
d.p('**FAKULTAS ILMU KOMPUTER**', align='center', indent=False)
d.p('**UNIVERSITAS PEMBANGUNAN NASIONAL “VETERAN” JAWA TIMUR**', align='center', indent=False)
d.p('**2026**', align='center', indent=False)

d.page_break()
d.p('**DAFTAR ISI**', align='center', indent=False)
d.blank(1)
d.toc()

# ================================================================ 1
d.h1('1. Pendahuluan')
d.h2('1.1 Tentang SIPinjam FIK')
d.p('SIPinjam FIK adalah aplikasi web untuk melihat ketersediaan dan mengajukan peminjaman ruang serta alat di lingkungan Fakultas Ilmu Komputer UPN “Veteran” Jawa Timur. Tahap uji coba mencakup Gedung Giri Santika II (FIK 2) yang terdiri atas tiga lantai.')
d.p('Melalui aplikasi ini peminjam dapat melihat ruang yang kosong pada jam tertentu lewat denah gedung, mengetahui apakah jadwal yang diinginkan berbenturan dengan kuliah atau peminjaman lain, mengajukan peminjaman ruang dan alat, lalu memantau status pengajuannya. Pengelola ruang dapat memproses persetujuan, mencatat serah-terima dan pengembalian, menjadwalkan perawatan, mengelola data ruang dan alat, serta melihat laporan pemakaian.')
d.p('Buku petunjuk ini menjelaskan cara menggunakan setiap menu sesuai peran pengguna. Seluruh gambar diambil dari aplikasi yang berjalan di production menggunakan akun demo.')

d.h2('1.2 Peran Pengguna')
d.table(['Peran', 'Tempat', 'Yang dapat dilakukan'], [
    ['Mahasiswa', 'Situs peminjam', 'Melihat denah, mengajukan peminjaman, memantau dan membatalkan pengajuan sendiri'],
    ['Ormawa / Himpunan', 'Situs peminjam', 'Sama seperti mahasiswa, ditambah wajib mengisi nama organisasi dan mengunggah surat permohonan'],
    ['Dosen', 'Situs peminjam', 'Sama seperti mahasiswa'],
    ['Laboran', 'Panel pengelola', 'Memproses peminjaman, serah-terima, perawatan, dan data aset untuk laboratorium yang dikelolanya'],
    ['Tata Usaha (TU)', 'Panel pengelola', 'Memproses peminjaman ruang kelas dan R. Seminar, mengelola ruang, jadwal kuliah, dan kalender akademik'],
    ['Pimpinan (Wakil Dekan II)', 'Panel pengelola', 'Memberi persetujuan tingkat 2, melihat data seluruh unit, laporan, dan audit log'],
    ['Superadmin', 'Panel pengelola', 'Mengelola seluruh data, termasuk gedung, lantai, unit pengelola, dan akun pengguna'],
], [3.6, 3.2, 8.2], caption='Tabel 1. Peran pengguna SIPinjam FIK')

d.h2('1.3 Alamat Akses dan Kebutuhan')
d.bullets([
    f'**Situs peminjam:** {SITE}',
    f'**Panel pengelola:** {SITE}/admin',
    '**Perangkat:** komputer atau ponsel dengan peramban (browser) modern dan koneksi internet. Tampilan menyesuaikan ukuran layar.',
    '**Jam peminjaman:** pukul 07.00–21.00 WIB, kelipatan 30 menit, dalam satu hari.',
])

# ================================================================ 2
d.h1('2. Akun dan Akses')
d.h2('2.1 Masuk ke Aplikasi')
gambar(L / '04-masuk.png', 'Halaman Masuk', 'Halaman Masuk dengan isian email dan kata sandi serta daftar akun demo')
blok('Semua pengguna', f'Tombol **Masuk** di pojok kanan atas, atau {SITE}/masuk',
     'Masuk menggunakan akun yang terdaftar.',
     ['Buka situs SIPinjam FIK, lalu klik **Masuk**.',
      'Isi **Email** dan **Kata sandi**. Centang **Ingat saya** bila perangkat milik pribadi.',
      'Klik tombol **Masuk**.'],
     'Mahasiswa, ormawa, dan dosen diarahkan ke halaman **Pengajuan saya**. Laboran, TU, pimpinan, dan superadmin diarahkan ke panel pengelola.',
     'Halaman ini dipakai oleh semua peran, termasuk pengelola. Pada masa uji coba, halaman ini menampilkan daftar akun demo; klik salah satu email untuk mengisi formulir secara otomatis. Percobaan masuk dibatasi 10 kali per menit untuk setiap akun.')

d.h2('2.2 Membuka Panel Pengelola')
blok('Laboran, TU, pimpinan, superadmin', f'{SITE}/admin, atau tautan **Panel pengelola** di bagian bawah situs',
     'Membuka panel pengelola secara langsung.',
     ['Buka alamat panel pengelola.',
      'Bila belum masuk, aplikasi mengarahkan ke halaman **Masuk** yang sama seperti subbab 2.1. Isi email dan kata sandi, lalu klik **Masuk**.'],
     'Dasbor panel terbuka sesuai peran.')
gambar(M / 'm29-403-peminjam.png', 'Akun peminjam yang membuka panel pengelola', 'Halaman Akun ini tidak punya akses panel pengelola dengan tombol Keluar dan masuk dengan akun lain serta Ke Pengajuan saya')
d.p('Akun peminjam (mahasiswa, ormawa, dosen) tidak dapat membuka panel. Bila akun peminjam membuka alamat panel, muncul halaman **Akun ini tidak punya akses panel pengelola** yang menyebutkan akun yang sedang dipakai. Klik **Keluar dan masuk dengan akun lain** untuk berganti ke akun pengelola, atau **Ke Pengajuan saya** untuk kembali.')

d.h2('2.3 Keluar')
d.p('Pada situs peminjam, klik tombol **Keluar** di bagian atas halaman (di ponsel: buka **Menu** lalu pilih **Keluar**). Pada panel pengelola, klik ikon akun di pojok kanan atas lalu pilih **Keluar**; aplikasi kembali ke halaman **Masuk**.')

d.h2('2.4 Pendaftaran Akun dan Lupa Kata Sandi')
d.p('Aplikasi belum menyediakan pendaftaran mandiri maupun fitur lupa kata sandi. Akun dibuat oleh superadmin melalui menu **Pengguna**, dan kata sandi juga diganti oleh superadmin (lihat subbab 6.4). Bila lupa kata sandi, hubungi pengelola aplikasi.')

# ================================================================ 3
d.h1('3. Panduan untuk Peminjam')
d.p('Bab ini berlaku untuk peran **mahasiswa**, **ormawa/himpunan**, dan **dosen**.')

d.h2('3.1 Beranda dan Denah Gedung')
gambar(M / 'm01-onboarding.png', 'Pengenalan tiga langkah saat pertama membuka beranda', 'Beranda dengan jendela Langkah 1 dari 3: Pilih lantai dan jam')
d.p('Saat pertama kali membuka beranda, aplikasi menampilkan pengenalan singkat tiga langkah. Klik **Lanjut** untuk membaca atau **Lewati** untuk menutupnya. Pengenalan ini hanya tampil sekali pada peramban yang sama.')
gambar(L / '01-beranda-denah.png', 'Beranda: denah Lantai 2 dengan Lab. INSYDE terpilih', 'Beranda dengan panel lantai di kiri, denah di tengah, detail ruang di kanan, dan strip waktu di bawah')
blok('Semua pengunjung, tanpa perlu masuk', f'Beranda — {SITE}',
     'Melihat ruang yang kosong, sedang kuliah, atau dipinjam pada tanggal dan jam tertentu.',
     ['Pilih lantai pada tombol bernomor **3 / 2 / 1** di panel kiri. Angka “x/y kosong” menunjukkan jumlah ruang yang kosong pada jam terpilih.',
      'Atur tanggal pada strip waktu di bawah denah: klik **‹** atau **›** untuk hari sebelumnya/berikutnya, atau klik tanggal untuk memilih dari kalender.',
      'Geser penanda merah pada strip waktu untuk memilih jam (per 30 menit). Tinggi batang abu-abu menunjukkan kepadatan pemakaian gedung.',
      'Klik **Sekarang** untuk kembali ke tanggal dan jam saat ini.',
      'Klik sebuah ruang pada denah atau pada daftar ruang di panel kiri untuk membuka detailnya.'],
     'Panel kanan menampilkan status ruang, kapasitas, pengelola, alur persetujuan, fasilitas, alat di ruang, jadwal hari itu, serta tombol **Ajukan peminjaman**.',
     'Gunakan tombol **+**, **−**, dan **1:1** di pojok denah untuk memperbesar, memperkecil, dan mengembalikan ukuran denah.')

d.table(['Tampilan ruang', 'Arti'], [
    ['Putih berbingkai hijau dengan titik hijau', 'Kosong, dapat diajukan'],
    ['Biru bergaris miring', 'Sedang dipakai kuliah'],
    ['Merah', 'Dipinjam (sudah disetujui atau sedang dipakai)'],
    ['Kuning berbingkai putus-putus', 'Menunggu persetujuan pengajuan lain'],
    ['Abu-abu gelap bersilang', 'Sedang perawatan'],
    ['Abu-abu muda', 'Tidak dapat dipinjam (kantor, toilet, perpustakaan, ruang teknis)'],
], [6, 9], caption='Tabel 2. Arti warna ruang pada denah')
d.p('Tangga digambar dengan garis anak tangga dan panah arah: naik di Lantai 1, turun di Lantai 2 dan Lantai 3, mengikuti papan denah evakuasi gedung.')

d.h2('3.2 Mencari Ruang dengan Filter')
gambar(L / '03-filter-status.png', 'Filter status “Kosong” pada denah Lantai 3', 'Denah Lantai 3 dengan filter status Kosong aktif')
blok('Semua pengunjung', 'Panel kiri beranda — bagian **Status** dan **Filter ruang**',
     'Menonjolkan ruang yang sesuai kebutuhan.',
     ['Klik salah satu status pada bagian **Status** (misalnya **Kosong**) untuk menonjolkan ruang berstatus tersebut; klik lagi untuk mematikan.',
      'Buka **Filter ruang**, lalu isi **Kapasitas min.**, pilih **Jenis** (kelas, laboratorium, seminar), dan centang **Fasilitas** yang dibutuhkan.',
      'Klik **Hapus semua filter** untuk kembali ke tampilan awal.'],
     'Ruang yang tidak sesuai filter diredupkan pada denah dan daftar ruang.')

d.h2('3.3 Mengajukan Peminjaman')
gambar(M / 'm03-form-tersedia.png', 'Formulir pengajuan dengan status “Tersedia pada jam ini”', 'Formulir Ajukan peminjaman R. Kelas 101 pukul 13.00–15.00 dengan ringkasan dan status tersedia')
blok('Mahasiswa, ormawa, dosen (harus masuk)', f'Tombol **Ajukan peminjaman** di panel detail ruang, menu **Ajukan**, atau {SITE}/pengajuan/baru',
     'Mengajukan peminjaman ruang dan/atau alat.',
     ['Isi bagian **1. Waktu**: tanggal, jam mulai, dan jam selesai. Jika dibuka dari denah, ruang dan jam sudah terisi otomatis.',
      'Isi bagian **2. Ruang & alat**: pilih ruang (boleh dikosongkan bila hanya meminjam alat), centang alat ber-nomor seri, dan isi jumlah untuk alat berjumlah. Alat yang tampil hanya milik unit pengelola ruang yang dipilih.',
      'Isi bagian **3. Kegiatan**: tujuan kegiatan, jumlah peserta (tidak boleh melebihi kapasitas ruang), dan keterangan bila perlu.',
      'Periksa panel **Ringkasan** di kanan (ruang, tanggal, jam, pengelola, kapasitas, dan alur persetujuan) serta kotak **Ketersediaan**.',
      'Jika ketersediaan menunjukkan **Tersedia pada jam ini**, klik **Kirim pengajuan**.'],
     'Muncul pesan “Pengajuan terkirim dan menunggu persetujuan pengelola.” dan halaman detail pengajuan terbuka.',
     'Satu pengajuan hanya untuk satu unit pengelola. R. Seminar dan alat bertanda **2 tingkat** memerlukan persetujuan pengelola lalu Wakil Dekan II.')

gambar(L / '05-form-bentrok.png', 'Ketersediaan menunjukkan bentrok beserta jam kosong terdekat', 'Formulir pengajuan R. Kelas 101 pukul 08.00–10.00 yang bentrok dengan dua jadwal kuliah')
d.p('Jika waktu yang dipilih bentrok dengan kuliah, peminjaman lain, atau perawatan, atau stok alat tidak mencukupi, kotak **Ketersediaan** berwarna merah dan menyebutkan penyebabnya. Tombol **Kirim pengajuan** dinonaktifkan. Pilihan yang tersedia:')
d.bullets([
    'Klik salah satu **Jam kosong terdekat** atau **Ruang serupa yang kosong** untuk langsung mengganti pilihan.',
    'Klik **Masuk daftar tunggu** untuk tetap mengajukan. Pengajuan akan naik otomatis menjadi “Menunggu persetujuan” bila slot tersebut dilepas (dibatalkan, ditolak, atau kedaluwarsa).',
])
d.p('Pemeriksaan di formulir hanyalah bantuan; keputusan akhir dilakukan sistem saat pengajuan dikirim. Jika slot telanjur diambil pengguna lain, formulir menampilkan pesan “Pengajuan ditolak” beserta alasannya.')

gambar(M / 'm04-form-ormawa.png', 'Isian tambahan untuk ormawa: nama organisasi dan surat permohonan', 'Formulir pengajuan akun ormawa dengan isian Nama ormawa/himpunan dan Surat permohonan')
d.p('Untuk akun **ormawa/himpunan**, bagian **3. Kegiatan** memiliki dua isian wajib tambahan: **Nama ormawa / himpunan** dan **Surat permohonan** berupa berkas PDF, JPG, atau PNG berukuran maksimal 2 MB.')

d.h2('3.4 Memantau Pengajuan')
gambar(M / 'm05-pengajuan-saya.png', 'Halaman Pengajuan saya', 'Halaman Pengajuan saya berisi poin sanksi, status akun, dan daftar pengajuan')
blok('Mahasiswa, ormawa, dosen', f'Menu **Pengajuan saya** — {SITE}/pengajuan',
     'Melihat seluruh pengajuan beserta statusnya.',
     ['Buka menu **Pengajuan saya**.', 'Lihat status setiap pengajuan pada label di sisi kanan.', 'Klik sebuah pengajuan untuk membuka detailnya.'],
     'Bagian atas menampilkan **poin sanksi** 90 hari terakhir dan **status akun** (Aktif/Diblokir).')
gambar(L / '07-detail-tahapan.png', 'Detail pengajuan dengan tahapan persetujuan', 'Detail pengajuan Kuliah tamu industri di R. Seminar dengan tahapan')
d.p('Halaman detail menampilkan **Tahapan** pengajuan: Diajukan → persetujuan pengelola → Wakil Dekan II (bila diperlukan) → Disetujui → Dipinjam → Selesai. Tahap yang sudah lewat bertanda centang, tahap yang sedang berjalan bertanda merah dengan keterangan “Sedang menunggu”, dan bila ditolak tampil alasan penolakannya. Bagian **Yang dipinjam** menampilkan daftar ruang dan alat.')
d.table(['Status', 'Arti'], [
    ['Daftar tunggu', 'Menunggu slot kosong; naik otomatis bila slot dilepas'],
    ['Menunggu persetujuan', 'Menunggu keputusan pengelola unit'],
    ['Disetujui tingkat 1', 'Disetujui pengelola, menunggu Wakil Dekan II'],
    ['Disetujui', 'Siap digunakan; serah-terima dilakukan pengelola'],
    ['Sedang dipinjam', 'Ruang/alat sedang digunakan'],
    ['Terlambat dikembalikan', 'Melewati jam selesai tanpa pengembalian'],
    ['Selesai', 'Pengembalian sudah dicatat'],
    ['Ditolak', 'Ditolak pengelola atau pimpinan, beserta alasannya'],
    ['Dibatalkan', 'Dibatalkan peminjam atau pengelola'],
    ['Kedaluwarsa', 'Tidak diproses hingga batas waktu (48 jam setelah diajukan atau saat waktu mulai, mana yang lebih dulu)'],
], [4.5, 10.5], caption='Tabel 3. Status pengajuan')

d.h2('3.5 Membatalkan Pengajuan')
gambar(M / 'm06-dialog-batal.png', 'Dialog konfirmasi pembatalan', 'Dialog Batalkan pengajuan ini? dengan tombol Tidak jadi dan Ya, batalkan')
blok('Mahasiswa, ormawa, dosen', 'Halaman detail pengajuan — tombol **Batalkan pengajuan**',
     'Membatalkan pengajuan yang belum dipinjam.',
     ['Buka detail pengajuan.', 'Klik **Batalkan pengajuan**.', 'Pada dialog yang muncul, klik **Ya, batalkan** untuk melanjutkan atau **Tidak jadi** untuk menutup dialog.'],
     'Muncul pesan “Pengajuan dibatalkan. Slot dilepas untuk antrean berikutnya.”',
     'Tombol hanya tersedia untuk status Daftar tunggu, Menunggu persetujuan, Disetujui tingkat 1, dan Disetujui.')

d.h2('3.6 Poin Sanksi dan Pemblokiran Akun')
gambar(L / '06-pengajuan-saya.png', 'Akun yang diblokir karena poin sanksi', 'Halaman Pengajuan saya akun mahasiswa kedua dengan 11 poin dan status Diblokir')
d.p('Poin sanksi dicatat otomatis saat pengelola mencatat pengembalian: terlambat lebih dari 15 menit menambah 3 poin, dan kerusakan menambah 5 poin. Bila total poin dalam 90 hari mencapai 10, akun diblokir selama 30 hari dan pengajuan baru akan ditolak. Tanggal akhir blokir ditampilkan pada halaman Pengajuan saya.')

d.h2('3.7 Menggunakan Aplikasi di Ponsel')
gambar(L / '02-beranda-hp.png', 'Beranda di ponsel dengan detail ruang', 'Beranda pada layar ponsel dengan tombol Lt. 1, Lt. 2, Lt. 3 dan panel detail ruang dari bawah', width=5.5)
gambar(M / 'm02-menu-hp.png', 'Menu navigasi di ponsel', 'Menu navigasi ponsel berisi Denah, Ajukan peminjaman, Panduan, dan Masuk', width=5.5)
d.bullets([
    'Pilih lantai dengan tombol **Lt. 1 / Lt. 2 / Lt. 3** di atas denah. Denah dapat digeser ke samping.',
    'Ketuk ruang untuk membuka detailnya dari bagian bawah layar; tombol **Daftar ruang** membuka daftar ruang lantai tersebut.',
    'Ketuk **Menu** di pojok kanan atas untuk membuka Denah, Ajukan peminjaman, Panduan, Pengajuan saya, serta Masuk/Keluar.',
])

d.h2('3.8 Halaman Panduan')
gambar(L / '08-panduan.png', 'Halaman Panduan meminjam', 'Halaman Panduan meminjam')
d.p(f'Halaman **Panduan** ({SITE}/panduan) merangkum empat langkah meminjam, arti warna pada denah, dan jam operasional. Halaman ini dapat dibuka tanpa masuk.')

# ================================================================ 4
d.h1('4. Panduan untuk Pengelola Unit (Laboran dan Tata Usaha)')
d.p('Data yang tampil di panel dibatasi otomatis sesuai unit yang dikelola: laboran hanya melihat data laboratoriumnya, sedangkan TU melihat data ruang kelas dan R. Seminar.')

d.h2('4.1 Dasbor')
gambar(L / '09-dasbor-tu.png', 'Dasbor panel untuk Tata Usaha', 'Dasbor panel pengelola untuk Tata Usaha')
blok('Laboran, TU, pimpinan, superadmin', f'Menu **Dasbor** — {SITE}/admin',
     'Melihat ringkasan pekerjaan hari ini.',
     ['Masuk ke panel; dasbor terbuka otomatis.', 'Perhatikan kartu ringkasan dan tabel di bawahnya.'],
     'Kartu **Menunggu persetujuan Anda**, **Peminjaman hari ini**, **Sedang dipinjam**, **Terlambat dikembalikan**, dan **Perawatan aktif**, tabel **Antrean persetujuan saya**, tabel **Peminjaman hari ini**, serta denah gedung.')
gambar(M / 'm22-dasbor-laboran.png', 'Dasbor untuk laboran (data unit laboratorium)', 'Dasbor panel untuk laboran Lab INSYDE')

d.h2('4.2 Antrean Persetujuan')
gambar(L / '10-antrean.png', 'Menu Antrean persetujuan', 'Halaman Antrean Persetujuan berisi pengajuan yang menunggu')
gambar(M / 'm08-modal-setujui.png', 'Jendela persetujuan dengan catatan opsional', 'Jendela Setujui dengan isian Catatan (opsional) dan tombol Kirim')
blok('Laboran, TU, pimpinan', f'Menu **Antrean persetujuan** — {SITE}/admin/approvals',
     'Menyetujui atau menolak pengajuan yang menjadi wewenang Anda.',
     ['Buka menu **Antrean persetujuan**. Angka di samping menu menunjukkan jumlah pengajuan yang menunggu.',
      'Klik baris pengajuan untuk melihat detailnya bila diperlukan.',
      'Klik **Setujui**, isi catatan bila perlu, lalu klik **Kirim**.',
      'Atau klik **Tolak**, isi **Alasan penolakan** (wajib), lalu klik **Kirim**.',
      'Tombol **Proses berikutnya** mengambil pengajuan terlama yang tidak sedang diproses petugas lain, lalu meminta keputusan Setujui atau Tolak.'],
     'Status pengajuan berubah otomatis. Penolakan langsung melepas slot dan menaikkan daftar tunggu bila ada.')

d.h2('4.3 Peminjaman, Serah-terima, dan Pengembalian')
gambar(M / 'm09-peminjaman-tab.png', 'Menu Peminjaman dengan tab status', 'Halaman Peminjaman dengan tab Aktif, Menunggu persetujuan, Sedang dipinjam, Daftar tunggu, Riwayat, Semua')
blok('Laboran, TU, pimpinan, superadmin', f'Menu **Peminjaman** — {SITE}/admin/bookings',
     'Melihat seluruh peminjaman unit dan menjalankan tindakan sesuai statusnya.',
     ['Pilih tab **Aktif**, **Menunggu persetujuan**, **Sedang dipinjam**, **Daftar tunggu**, **Riwayat**, atau **Semua**.',
      'Gunakan kolom **Cari** untuk mencari kode atau kegiatan.',
      'Klik baris peminjaman untuk membuka detailnya.'],
     'Halaman detail menampilkan data pengajuan, ruang dan alat, persetujuan, serah-terima, serta tombol tindakan.')
gambar(L / '11-detail-peminjaman.png', 'Detail peminjaman', 'Halaman detail peminjaman PJM-AE939B50 berstatus Sedang dipinjam')
gambar(M / 'm10-modal-serah-terima.png', 'Jendela serah-terima', 'Jendela Serah-terima dengan checklist kondisi, catatan, dan foto kondisi')
blok('Laboran, TU, superadmin', 'Detail peminjaman berstatus **Disetujui** — tombol **Serah-terima**',
     'Mencatat saat ruang atau alat diserahkan kepada peminjam.',
     ['Buka detail peminjaman yang berstatus Disetujui.', 'Klik **Serah-terima**.',
      'Centang kondisi (**Ruang/alat bersih**, **Kelengkapan sesuai**, **Berfungsi baik**), isi catatan, dan unggah foto kondisi bila ada.', 'Klik **Kirim**.'],
     'Status berubah menjadi **Sedang dipinjam**.')
gambar(M / 'm11-modal-pengembalian.png', 'Jendela pengembalian', 'Jendela Pengembalian dengan checklist kondisi, pilihan Ada kerusakan, catatan, dan foto')
blok('Laboran, TU, superadmin', 'Detail peminjaman berstatus **Sedang dipinjam** atau **Terlambat** — tombol **Pengembalian**',
     'Mencatat pengembalian beserta kondisi barang.',
     ['Klik **Pengembalian**.', 'Centang kondisi saat dikembalikan.',
      'Aktifkan **Ada kerusakan** bila ada, lalu isi **Rincian kerusakan** (wajib bila diaktifkan).', 'Isi catatan dan unggah foto bila ada, lalu klik **Kirim**.'],
     'Status berubah menjadi **Selesai**. Menit keterlambatan dan poin sanksi dihitung otomatis.')
d.p('Tombol lain pada detail peminjaman: **Setujui** dan **Tolak** (bila menunggu keputusan Anda), **Batalkan** dengan alasan wajib, dan **Surat permohonan** untuk membuka surat yang diunggah ormawa.')

d.h2('4.4 Perawatan')
gambar(M / 'm12-perawatan.png', 'Menu Perawatan', 'Halaman Perawatan berisi daftar jadwal perawatan')
gambar(M / 'm13-perawatan-baru.png', 'Formulir jadwal perawatan', 'Formulir Buat Perawatan')
blok('Laboran, TU, superadmin (pimpinan hanya melihat)', f'Menu **Perawatan** — {SITE}/admin/maintenances',
     'Menjadwalkan perawatan ruang atau aset agar tidak dipinjam selama perawatan.',
     ['Klik **Buat Perawatan**.',
      'Isi **Pekerjaan**, pilih **Unit pengelola**, lalu pilih **Objek** (Ruang atau Aset) beserta ruang/asetnya.',
      'Isi waktu **Mulai** dan **Selesai**, **Status**, **Biaya**, dan **Rincian**.', 'Klik **Buat**.'],
     'Ruang/aset tidak dapat dipinjam selama jadwal tersebut, dan ruang yang dirawat ditandai **Perawatan** pada denah.',
     'Perawatan yang bentrok dengan kuliah atau peminjaman yang sudah ada akan ditolak sistem.')

d.h2('4.5 Daftar Tunggu dan Poin Sanksi')
gambar(M / 'm14-daftar-tunggu.png', 'Menu Daftar Tunggu', 'Halaman Daftar Tunggu')
d.p(f'Menu **Daftar Tunggu** ({SITE}/admin/waitlists) hanya untuk dilihat. Pengajuan di daftar tunggu dinaikkan otomatis oleh sistem bila slot dilepas.')
gambar(M / 'm15-poin-sanksi.png', 'Menu Poin Sanksi', 'Halaman Poin Sanksi berisi riwayat poin per peminjam')
blok('Laboran, TU, superadmin (pimpinan hanya melihat)', f'Menu **Poin Sanksi** — {SITE}/admin/penalty-points',
     'Melihat riwayat poin dan menambahkan poin secara manual bila diperlukan.',
     ['Klik **Buat Poin sanksi**.', 'Pilih **Peminjam**, **Alasan**, isi **Poin** dan **Keterangan**.', 'Klik **Buat**.'],
     'Bila total poin peminjam mencapai batas, akunnya diblokir otomatis.')

d.h2('4.6 Ruang, Aset, dan Stok Alat')
gambar(M / 'm16-ruang.png', 'Menu Ruang', 'Halaman Ruang berisi daftar ruang beserta kapasitas dan pengelolanya')
blok('Lihat: laboran, TU, pimpinan, superadmin; ubah Ruang, Aset, Stok Alat: laboran, TU, superadmin (sesuai unit); ubah Fasilitas: TU, superadmin', f'Menu **Ruang** ({SITE}/admin/rooms), **Aset**, **Stok Alat**, dan **Fasilitas**',
     'Mengelola data ruang, alat ber-nomor seri, dan alat berjumlah.',
     ['Buka menu yang diinginkan.', 'Klik **Buat ...** untuk menambah data, atau **Ubah** pada baris untuk mengubah.',
      'Isi formulir, lalu klik **Simpan**.'],
     'Perubahan langsung terlihat pada denah dan formulir pengajuan.',
     'Kolom **Terverifikasi** menandai data yang sudah dicek di lapangan. Data contoh pada masa uji coba bertanda belum terverifikasi.')
gambar(M / 'm18-aset.png', 'Menu Aset (alat ber-nomor seri)', 'Halaman Aset milik Laboratorium INSYDE')
gambar(M / 'm19-stok.png', 'Menu Stok Alat (alat berjumlah)', 'Halaman Stok Alat')
gambar(M / 'm17-import-csv.png', 'Jendela Import CSV', 'Jendela Impor Ruang dengan tautan unduh contoh berkas CSV')
blok('Ruang dan Jadwal kuliah: TU, superadmin. Aset dan Stok alat: pengelola unit', 'Tombol **Import CSV** pada menu Ruang, Aset, Stok Alat, dan Jadwal Kuliah',
     'Memasukkan banyak data sekaligus dari berkas CSV.',
     ['Klik **Import CSV**.', 'Klik **Unduh contoh berkas CSV** dan isi berkas sesuai kolom contoh.',
      'Klik **Choose file**, pilih berkas, lalu klik **Impor**.'],
     'Baris dengan kode yang sudah ada diperbarui dan ditandai terverifikasi. Baris yang gagal (misalnya jadwal yang bentrok) dapat diunduh dari notifikasi hasil impor.')

d.h2('4.7 Jadwal Kuliah, Semester, dan Kalender Akademik')
gambar(L / '15-jadwal-kuliah.png', 'Menu Jadwal Kuliah', 'Halaman Jadwal Kuliah')
blok('Lihat: laboran, TU, pimpinan, superadmin; ubah: TU, superadmin', f'Menu **Jadwal Kuliah** ({SITE}/admin/course-schedules), **Semester**, dan **Kalender Akademik**',
     'Mengatur jadwal kuliah mingguan yang otomatis mengunci ruang.',
     ['Pastikan semester berjalan sudah ada di menu **Semester**.',
      'Tambahkan jadwal di menu **Jadwal Kuliah** (atau gunakan **Import CSV**): ruang, hari, jam mulai–selesai, dan mata kuliah.',
      'Tambahkan libur, UTS, atau UAS di menu **Kalender Akademik** dan aktifkan **Meniadakan kuliah** bila kuliah tidak berlangsung.'],
     'Jadwal kuliah muncul di denah setiap minggu sepanjang semester, kecuali pada tanggal libur/UTS/UAS.')
gambar(M / 'm21-semester.png', 'Menu Semester', 'Halaman Semester')
gambar(M / 'm20-kalender.png', 'Menu Kalender Akademik', 'Halaman Kalender Akademik berisi UTS, UAS, dan libur')

d.h2('4.8 Denah Gedung di Panel')
gambar(L / '12-denah-admin.png', 'Menu Denah gedung di panel', 'Halaman Denah gedung di panel pengelola')
d.p(f'Menu **Denah gedung** ({SITE}/admin/denah) menampilkan denah yang sama dengan situs peminjam untuk memantau pemakaian ruang. Cara menggunakannya sama seperti subbab 3.1.')

d.h2('4.9 Laporan')
gambar(L / '13-laporan-heatmap.png', 'Menu Laporan — Heatmap Utilisasi (pratinjau Excel)', 'Halaman Laporan tab Heatmap Utilisasi')
blok('Laboran, TU, pimpinan, superadmin', f'Menu **Laporan** — {SITE}/admin/laporan',
     'Melihat dan mengunduh laporan pemakaian.',
     ['Pilih jenis laporan pada tab: **Utilisasi Ruang**, **Heatmap Utilisasi**, **Permintaan vs Stok Alat**, **Lama Persetujuan**, **Keterlambatan & Kerusakan**, **Biaya Perawatan**, **Rekap Peminjaman**, **Riwayat Peminjaman**, atau **Jadwal Kuliah**.',
      'Atur **Dari tanggal** dan **Sampai tanggal** (bawaannya tanggal 1 sampai akhir bulan berjalan), atau klik pilihan cepat **Bulan ini**, **Bulan lalu**, **30 hari**, **Tahun ini**.',
      'Pilih **Unit pengelola** (laboran dan TU otomatis terkunci pada unitnya).',
      'Klik **Lihat PDF** atau **Lihat Excel** untuk pratinjau, lalu **Unduh PDF** atau **Unduh Excel**.',
      'Klik **Perbarui data** untuk menghitung ulang ringkasan laporan dari data terbaru.'],
     'Ringkasan angka di bawah filter dan pratinjau laporan di sebelah kanan.')
gambar(L / '14-laporan-utilisasi.png', 'Laporan Utilisasi Ruang (pratinjau Excel)', 'Halaman Laporan tab Utilisasi Ruang')
d.p('Pengajuan yang masih menunggu persetujuan tidak dihitung sebagai jam dipinjam. Ringkasan pemakaian diperbarui otomatis setiap malam; untuk melihat perubahan hari ini, klik **Perbarui data**.')
gambar(L / '18-laporan-riwayat.png', 'Laporan Riwayat Peminjaman (pratinjau Excel)', 'Halaman Laporan tab Riwayat Peminjaman berisi daftar setiap pengajuan')
d.p('Laporan **Riwayat Peminjaman** berisi satu baris untuk setiap pengajuan pada periode terpilih: kode, tanggal, jam, peminjam, organisasi, unit, ruang/alat, kegiatan, jumlah peserta, status, pemberi keputusan, dan waktu diajukan. Laporan ini dapat diunduh sebagai arsip riwayat peminjaman.')
gambar(L / '19-laporan-jadwal.png', 'Laporan Jadwal Kuliah (pratinjau Excel)', 'Halaman Laporan tab Jadwal Kuliah berisi jadwal mingguan per ruang')
d.p('Laporan **Jadwal Kuliah** berisi jadwal kuliah mingguan per ruang (hari, jam, ruang, mata kuliah, kelas, dosen, dan prodi) beserta jumlah pertemuan pada periode terpilih. Tanggal libur, UTS, dan UAS yang meniadakan kuliah tidak dihitung sebagai pertemuan.')

d.h2('4.10 Memproses Persetujuan dari Ponsel')
gambar(L / '17-antrean-hp.png', 'Antrean persetujuan di ponsel', 'Antrean persetujuan pada layar ponsel dengan tombol Setujui dan Tolak', width=5.5)
d.p('Panel pengelola dapat dibuka dari ponsel. Menu samping tersembunyi dan dapat dibuka dengan ikon garis tiga di kiri atas. Pada antrean persetujuan, setiap baris menampilkan kegiatan, waktu, serta tombol **Setujui** dan **Tolak**.')

# ================================================================ 5
d.h1('5. Panduan untuk Pimpinan (Wakil Dekan II)')
gambar(M / 'm23-antrean-pimpinan.png', 'Antrean persetujuan tingkat 2 untuk pimpinan', 'Antrean Persetujuan akun pimpinan berisi pengajuan tingkat 2')
blok('Pimpinan', f'Menu **Antrean persetujuan** — {SITE}/admin/approvals',
     'Memberi persetujuan tingkat 2 untuk R. Seminar dan alat bernilai tinggi.',
     ['Buka **Antrean persetujuan**; yang tampil hanya pengajuan yang sudah disetujui pengelola (tingkat 1).',
      'Klik **Setujui** atau **Tolak** (alasan wajib), lalu **Kirim**.'],
     'Pengajuan yang disetujui berstatus **Disetujui**; peminjam dapat melihatnya pada tahapan pengajuan.')
d.p('Selain itu pimpinan dapat melihat data seluruh unit pada menu Peminjaman, Perawatan, Ruang & Aset, Akademik, Laporan, dan Audit Log, tetapi tidak melakukan serah-terima.')
gambar(L / '16-audit-log.png', 'Menu Audit Log', 'Halaman Audit Log berisi riwayat perubahan data')
blok('Pimpinan, superadmin', f'Menu **Audit Log** — {SITE}/admin/audit-logs',
     'Menelusuri riwayat perubahan penting.',
     ['Buka menu **Audit Log**.', 'Gunakan filter atau urutkan berdasarkan waktu.'],
     'Daftar perubahan berisi waktu, tabel, aksi, status lama dan baru, pelaku, serta jumlah kolom yang berubah. Menu ini hanya untuk dibaca.')

# ================================================================ 6
d.h1('6. Panduan untuk Superadmin')
d.p('Superadmin memiliki seluruh akses pengelola unit dan pimpinan, ditambah menu berikut.')
d.h2('6.1 Gedung')
gambar(M / 'm24-gedung.png', 'Menu Gedung', 'Halaman Gedung')
d.p(f'Menu **Gedung** ({SITE}/admin/buildings) menyimpan nama gedung, nama singkat, alamat, serta jam buka dan tutup. Klik **Buat Gedung** atau **Ubah** untuk mengelola data.')
d.h2('6.2 Lantai dan Denah')
gambar(M / 'm25-lantai-edit.png', 'Mengubah data lantai dan denah', 'Halaman Ubah Lantai dengan isian Denah (JSON)')
d.p(f'Menu **Lantai** ({SITE}/admin/floors) menyimpan nomor dan nama lantai serta **Denah (JSON)** yang menentukan posisi setiap ruang pada denah. Isian denah bersifat teknis; ubah hanya bila tata letak gedung berubah.')
d.h2('6.3 Unit Pengelola')
gambar(M / 'm26-unit.png', 'Menu Unit Pengelola', 'Halaman Unit Pengelola')
d.p(f'Menu **Unit Pengelola** ({SITE}/admin/units) berisi fakultas, Tata Usaha, pimpinan, program studi, dan laboratorium. Setiap ruang, aset, laboran, dan petugas TU terhubung ke salah satu unit.')
d.h2('6.4 Pengguna')
gambar(M / 'm27-pengguna.png', 'Menu Pengguna', 'Halaman Pengguna')
gambar(M / 'm28-pengguna-edit.png', 'Mengubah data pengguna', 'Halaman Ubah Pengguna')
blok('Superadmin', f'Menu **Pengguna** — {SITE}/admin/users',
     'Membuat akun, mengatur peran, mengganti kata sandi, dan membuka blokir.',
     ['Klik **Buat Pengguna** atau **Ubah** pada baris pengguna.',
      'Isi **Nama**, **Email**, **Peran**, dan **Unit** (wajib untuk laboran dan TU), serta **NIM/NIP** dan **Telepon** bila ada.',
      'Untuk mengganti kata sandi, isi kolom **Kata sandi**.',
      'Untuk membuka blokir, kosongkan kolom **Diblokir sampai**.', 'Klik **Simpan**.'],
     'Pengguna dapat masuk dengan data baru sesuai perannya.')

# ================================================================ 7
d.h1('7. FAQ dan Tips')
for q, a in [
    ('Mengapa tombol Kirim pengajuan tidak bisa diklik?', 'Kotak Ketersediaan menunjukkan bentrok atau stok kurang. Pilih jam kosong terdekat, ruang serupa, atau gunakan Masuk daftar tunggu.'),
    ('Mengapa alat yang saya cari tidak muncul di formulir?', 'Formulir hanya menampilkan alat milik unit pengelola ruang yang dipilih, karena satu pengajuan hanya untuk satu unit.'),
    ('Pengajuan saya berstatus Kedaluwarsa, apa artinya?', 'Pengajuan tidak diproses sampai batas waktu. Silakan ajukan ulang atau hubungi pengelola unit.'),
    ('Mengapa pengajuan saya ditolak padahal tadi ruangnya kosong?', 'Pengguna lain mungkin mengirim pengajuan untuk slot yang sama lebih dulu. Sistem selalu menolak pengajuan kedua yang bentrok.'),
    ('Mengapa akun saya tidak bisa mengajukan?', 'Akun sedang diblokir karena poin sanksi. Tanggal akhir blokir terlihat di halaman Pengajuan saya.'),
    ('Mengapa menu di panel berbeda dengan rekan saya?', 'Menu dan data yang tampil mengikuti peran dan unit akun masing-masing.'),
    ('Muncul pesan “Halaman sudah terlalu lama dibuka atau Anda baru masuk/keluar di tab lain”?', 'Formulir yang dikirim sudah kedaluwarsa, misalnya halaman dibiarkan terbuka lebih dari 2 jam atau Anda masuk/keluar di tab lain. Data yang tadi diisi belum diproses; silakan isi kata sandi atau kirim ulang formulirnya.'),
    ('Mengapa jam dipinjam di laporan belum berubah setelah pengajuan disetujui?', 'Ringkasan laporan diperbarui setiap malam. Klik **Perbarui data** di menu Laporan untuk menghitung ulang sekarang, dan pastikan rentang tanggal mencakup tanggal peminjaman.'),
    ('Muncul pesan “Too Many Requests” saat masuk?', 'Percobaan masuk untuk akun tersebut sudah 10 kali dalam satu menit. Tunggu sekitar satu menit lalu coba lagi.'),
]:
    d.p(f'**{q}**', indent=False)
    d.p(a)

# ================================================================ 8
d.h1('8. Kontak Bantuan')
d.p('Untuk kendala penggunaan atau perubahan data, hubungi:')
d.bullets(['**Tata Usaha FIK:** [email/nomor kontak TU FIK]', '**Pengelola aplikasi:** [nama dan email pengelola]'])

# ================================================================ 9
d.h1('9. Penutup')
d.p('Buku petunjuk ini menjelaskan penggunaan SIPinjam FIK sesuai fitur yang tersedia pada masa uji coba di Gedung Giri Santika II. Data kapasitas, fasilitas, jadwal kuliah, dan inventaris alat yang tampil saat ini masih berupa data contoh dan akan diperbarui setelah verifikasi lapangan. Fitur pendaftaran mandiri, lupa kata sandi, dan notifikasi email/WhatsApp belum tersedia.')
d.p('Masukan dari pengguna sangat membantu pengembangan aplikasi selanjutnya, termasuk penambahan gedung lain di lingkungan Fakultas Ilmu Komputer.')

pages_file = os.environ.get('TOC_PAGES')
if pages_file and os.path.exists(pages_file):
    d.toc_pages = json.load(open(pages_file))
json.dump([t for _, t in d.headings], open(os.environ.get('HEADINGS_OUT', '/dev/null'), 'w'))
OUT.parent.mkdir(parents=True, exist_ok=True)
d.save(str(OUT), 'Buku Petunjuk Penggunaan SIPinjam FIK', 'Kelompok SIPinjam FIK')
print('wrote', OUT, 'gambar', fig[0])
