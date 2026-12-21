"""Laporan akhir SIPinjam FIK (.docx) — isi dari dokumentasi proyek, skema database, dan tangkapan layar production."""
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).parent))
from docxlib import Doc  # noqa: E402

REPO = Path(__file__).resolve().parents[2]
SHOT = REPO / 'docs/screenshots/laporan'
OUT = REPO / 'docs/laporan/Laporan_SIPinjam_FIK.docx'

kamus = (REPO / 'docs/kamus-data.md').read_text(encoding='utf-8')


def table_list():
    block = kamus.split('## Daftar tabel', 1)[1].split('\n\n', 2)[1]
    rows = []
    for line in block.splitlines()[2:]:
        cells = [c.strip() for c in line.strip('|').split('|')]
        name = re.sub(r'\[`([^`]+)`\].*', r'\1', cells[1])
        rows.append([cells[0], name, cells[2]])
    return rows


def short_type(t):
    t = t.replace('character varying', 'varchar').replace('timestamp(0) with time zone', 'timestamptz')
    t = t.replace('timestamp(0) without time zone', 'timestamp').replace('time(0) without time zone', 'time')
    return t


def columns(table):
    section = kamus.split(f'\n## {table}\n', 1)[1].split('\n## ', 1)[0]
    rows = []
    for line in section.splitlines():
        if line.startswith('| `'):
            c = [x.strip() for x in line.strip('|').split('|')]
            if len(c) == 6:
                rows.append([c[0].strip('`'), short_type(c[1].replace('\\|', '|')), c[2], c[4] or '-', c[5].replace('\\|', '|') or '-'])
    return rows


d = Doc()

# ---------------------------------------------------------------- Sampul
d.p('LAPORAN AKHIR PROYEK', style='Title')
d.p('MATA KULIAH BASIS DATA LANJUT', style='Title')
d.image(str(Path(__file__).parent / 'assets/logo-upn.png'), 3.2, alt='Logo UPN “Veteran” Jawa Timur', border=False)
d.blank(1)
d.p('**SIPinjam FIK: Sistem Peminjaman Ruang dan Aset Fakultas Ilmu Komputer UPN “Veteran” Jawa Timur Berbasis PostgreSQL**', align='center', indent=False)
d.p('Studi Kasus Gedung Giri Santika II (FIK 2)', align='center', indent=False)
d.blank(1)
d.p('Disusun oleh: **Kelompok 7**', align='center', indent=False)
for name, npm in [('Bayu Samudro', '25081010099'), ('Agus Bayu Saputra', '25081010065'), ('Muhammad Baqir', '25081010035'), ('Dimas Nurul Yaqin', '25081010110'), ('Radith Pribadi Tegar', '25081010124'), ('Ega Putra Firmansyah', '25081010146'), ('Feivel Timithy Lengkong', '25081010345')]:
    d.p(f'{name} ({npm})', align='center', indent=False)
d.blank(1)
d.p('Dosen Pengampu: Ani Dijah Rahajoe', align='center', indent=False)
d.p('Kelas: Basis Data Lanjut F081', align='center', indent=False)
d.blank(1)
for line in ['PROGRAM STUDI INFORMATIKA', 'FAKULTAS ILMU KOMPUTER', 'UNIVERSITAS PEMBANGUNAN NASIONAL “VETERAN” JAWA TIMUR', '2026']:
    d.p(f'**{line}**', align='center', indent=False)

# ---------------------------------------------------------------- Kata pengantar
d.page_break()
d.p('**KATA PENGANTAR**', align='center', indent=False)
d.blank(1)
d.p('Puji syukur kami panjatkan ke hadirat Tuhan Yang Maha Esa atas rahmat dan karunia-Nya sehingga laporan akhir proyek berjudul “SIPinjam FIK: Sistem Peminjaman Ruang dan Aset Fakultas Ilmu Komputer UPN “Veteran” Jawa Timur Berbasis PostgreSQL” ini dapat diselesaikan. Laporan ini disusun untuk memenuhi tugas mata kuliah Basis Data Lanjut kelas F081, Program Studi Informatika, Fakultas Ilmu Komputer UPN “Veteran” Jawa Timur.')
d.p('Laporan ini membahas perancangan dan implementasi aplikasi peminjaman ruang dan alat dengan uji coba di Gedung Giri Santika II (FIK 2). Fokus utama proyek adalah penerapan fitur basis data lanjut, antara lain exclusion constraint, trigger, function PL/pgSQL, Row Level Security, materialized view, dan window function, untuk menjaga aturan peminjaman langsung di dalam basis data PostgreSQL.')
d.p('Kami mengucapkan terima kasih kepada Ani Dijah Rahajoe selaku dosen pengampu mata kuliah Basis Data Lanjut atas bimbingan dan ilmu yang diberikan selama perkuliahan, serta kepada semua pihak yang telah membantu penyusunan proyek ini.')
d.p('Kami menyadari bahwa laporan dan aplikasi ini masih memiliki kekurangan. Oleh karena itu, kritik dan saran yang membangun sangat kami harapkan. Semoga laporan ini bermanfaat bagi pembaca dan bagi pengembangan layanan peminjaman ruang di lingkungan Fakultas Ilmu Komputer.')
d.blank(1)
d.p('Surabaya, Desember 2026', align='right', indent=False)
d.blank(1)
d.p('**Kelompok 7**', align='right', indent=False)

# ---------------------------------------------------------------- Daftar isi, gambar, tabel
d.page_break()
d.p('**DAFTAR ISI**', align='center', indent=False)
d.blank(1)
d.toc()
d.page_break()
d.p('**DAFTAR GAMBAR**', align='center', indent=False)
d.blank(1)
d.list_of('Gambar')
d.page_break()
d.p('**DAFTAR TABEL**', align='center', indent=False)
d.blank(1)
d.list_of('Tabel')

# ================================================================ BAB I
d.h1('BAB I PENDAHULUAN')
d.h2('1.1 Latar Belakang')
d.p('Fakultas Ilmu Komputer (FIK) UPN “Veteran” Jawa Timur memiliki ruang kelas, laboratorium, ruang seminar, serta alat pendukung seperti proyektor, kamera, dan kabel HDMI yang dipakai bersama oleh mahasiswa, organisasi mahasiswa (ormawa), dan dosen. Ruang dan alat tersebut dikelola oleh unit yang berbeda: ruang kelas dan R. Seminar oleh Tata Usaha (TU), sedangkan laboratorium beserta alatnya oleh laboran masing-masing.')
d.p('Sebelum meminjam ruang, ada beberapa hal yang perlu dipastikan. Pertama, apakah ruang tersebut kosong pada jam yang diinginkan; untuk mengetahuinya peminjam perlu melihat jadwal kuliah dan peminjaman lain terlebih dahulu. Kedua, apakah jadwalnya bentrok; kuliah, peminjaman, dan perawatan perlu diperiksa bersamaan agar satu ruang tidak diajukan untuk dua kegiatan pada jam yang sama. Ketiga, setelah mengajukan, peminjam ingin mengetahui status pengajuannya: masih menunggu, sudah disetujui, atau ditolak beserta alasannya. Keempat, dari sisi pengelola, persetujuan, serah-terima alat, dan data pemakaian ruang lebih mudah dikelola bila tercatat di satu sistem.')
d.p('Masalah-masalah tersebut pada dasarnya adalah masalah integritas data: aturan seperti “satu ruang tidak boleh dipakai dua kegiatan pada waktu yang sama” atau “alat tidak boleh dipinjam melebihi stoknya” harus selalu benar, bahkan ketika banyak pengguna mengajukan peminjaman pada saat yang bersamaan. Oleh karena itu proyek ini membangun **SIPinjam FIK**, sistem peminjaman ruang dan aset yang menegakkan aturan bisnis langsung di dalam basis data PostgreSQL menggunakan fitur-fitur basis data lanjut, dengan uji coba pada Gedung Giri Santika II (FIK 2).')

d.h2('1.2 Rumusan Masalah')
d.bullets([
    'Bagaimana mencegah bentrok pemakaian ruang dan alat antara jadwal kuliah, peminjaman, dan perawatan secara pasti, termasuk ketika pengajuan dikirim bersamaan?',
    'Bagaimana memodelkan alur persetujuan bertingkat, daftar tunggu, serah-terima, dan sanksi sehingga aturannya tidak dapat dilanggar oleh aplikasi?',
    'Bagaimana membatasi akses data sehingga setiap pengelola unit hanya dapat melihat dan mengubah data unitnya?',
    'Bagaimana menyajikan informasi ketersediaan ruang dan laporan pemakaian yang akurat bagi pengguna dan pimpinan fakultas?',
], ordered=True)

d.h2('1.3 Tujuan')
d.bullets([
    'Menjamin tidak ada bentrok pemakaian ruang dan alat dengan menegakkan aturan di tingkat basis data (exclusion constraint, CHECK constraint, dan trigger).',
    'Menampilkan ketersediaan ruang secara langsung melalui denah gedung interaktif pada tanggal dan jam yang dipilih.',
    'Mengotomatiskan persetujuan bertingkat, daftar tunggu, pencatatan serah-terima, dan sanksi poin beserta pemblokiran akun.',
    'Menerapkan Row Level Security agar data setiap unit pengelola terlindungi.',
    'Menyediakan laporan utilisasi ruang, permintaan alat, lama persetujuan, keterlambatan, dan biaya perawatan dari materialized view dan function PostgreSQL.',
], ordered=True)

d.h2('1.4 Manfaat')
d.bullets([
    '**Bagi peminjam** (mahasiswa, ormawa, dosen): dapat melihat ruang kosong dan mengajukan peminjaman tanpa harus menghubungi petugas satu per satu, serta memantau status pengajuan.',
    '**Bagi pengelola** (TU dan laboran): antrean persetujuan, serah-terima, dan perawatan tercatat di satu tempat, dan bentrok dicegah oleh sistem.',
    '**Bagi pimpinan fakultas**: memperoleh data pemakaian ruang dan permintaan alat untuk perencanaan jadwal dan pengadaan.',
    '**Bagi mahasiswa pengembang**: menerapkan konsep basis data lanjut pada kasus nyata di lingkungan kampus.',
])

d.h2('1.5 Batasan Masalah')
d.bullets([
    'Uji coba dibatasi pada satu gedung, yaitu Gedung Giri Santika II (FIK 2) dengan tiga lantai dan sekitar 30 ruang, 18 di antaranya dapat dipinjam, serta sekitar 200 jadwal kuliah per minggu. Skema basis data dirancang agar gedung lain dapat ditambahkan cukup dengan data.',
    'Peminjaman berlangsung dalam satu hari, pukul 07.00–21.00 WIB, dengan kelipatan 30 menit, dan satu pengajuan hanya untuk satu unit pengelola.',
    'Nama dan posisi ruang diambil dari papan daftar ruang dan denah evakuasi gedung. Kapasitas, fasilitas, jadwal kuliah, dan inventaris alat masih berupa data contoh yang ditandai “belum diverifikasi”.',
    'Peminjaman kendaraan dinas, notifikasi email/WhatsApp, dan integrasi dengan SIAKAD berada di luar lingkup proyek.',
])

# ================================================================ BAB II
d.h1('BAB II ANALISIS DAN PERANCANGAN SISTEM')
d.h2('2.1 Gambaran Umum Sistem')
d.p('SIPinjam FIK terdiri atas dua bagian. **Situs peminjam** menampilkan denah interaktif Gedung Giri Santika II, formulir pengajuan dengan cek ketersediaan langsung, halaman “Pengajuan saya”, dan halaman panduan. **Panel pengelola** digunakan TU, laboran, pimpinan, dan superadmin untuk memproses antrean persetujuan, mencatat serah-terima dan pengembalian, menjadwalkan perawatan, mengelola data master (gedung, ruang, aset, jadwal kuliah) termasuk impor CSV, serta membuka menu Laporan.')
d.p('Prinsip utama perancangan adalah **aturan bisnis ditegakkan di basis data**. Aplikasi Laravel hanya membuat baris data dan menerjemahkan kode error PostgreSQL menjadi pesan berbahasa Indonesia; keputusan apakah suatu pengajuan sah atau tidak sepenuhnya diambil oleh PostgreSQL melalui constraint dan trigger.')

d.h2('2.2 Pengguna dan Hak Akses')
d.table(['Peran', 'Tempat', 'Hak akses utama'], [
    ['Mahasiswa', 'Situs', 'Melihat denah, mengajukan dan membatalkan peminjaman milik sendiri'],
    ['Ormawa', 'Situs', 'Seperti mahasiswa, wajib melampirkan surat permohonan'],
    ['Dosen', 'Situs', 'Seperti mahasiswa'],
    ['Laboran', 'Panel', 'Menyetujui, serah-terima, dan perawatan untuk laboratorium yang dikelolanya'],
    ['Tata Usaha', 'Panel', 'Menyetujui, serah-terima, dan perawatan untuk ruang kelas dan R. Seminar'],
    ['Pimpinan (Wakil Dekan II)', 'Panel', 'Persetujuan tingkat 2, melihat seluruh unit, laporan, dan audit log'],
    ['Superadmin', 'Panel', 'Mengelola seluruh data master, pengguna, dan kalender akademik'],
], [4, 2, 8], caption='Tabel 2.1 Peran pengguna dan hak akses')

d.h2('2.3 Alur Peminjaman')
d.p('Alur peminjaman dimulai ketika peminjam memilih ruang pada denah dan mengirim pengajuan. Basis data langsung menolak pengajuan yang bentrok, melebihi stok, melebihi kapasitas ruang, berada di luar jam operasional, atau diajukan oleh akun yang sedang diblokir. Pengajuan yang diterima berstatus **diajukan** dan masuk ke antrean pengelola unit. Ruang kelas dan laboratorium cukup disetujui satu tingkat, sedangkan R. Seminar serta alat bernilai tinggi memerlukan persetujuan tingkat kedua oleh Wakil Dekan II. Setelah disetujui, petugas mencatat serah-terima (status **dipinjam**) dan pengembalian (status **selesai**). Keterlambatan dan kerusakan menambah poin sanksi secara otomatis.')
d.table(['Status', 'Arti', 'Transisi sah berikutnya'], [
    ['draft', 'Masuk daftar tunggu', 'diajukan, dibatalkan, kedaluwarsa'],
    ['diajukan', 'Menunggu persetujuan tingkat 1', 'disetujui_1, disetujui, ditolak, dibatalkan, kedaluwarsa'],
    ['disetujui_1', 'Menunggu persetujuan tingkat 2', 'disetujui, ditolak, dibatalkan, kedaluwarsa'],
    ['disetujui', 'Siap diambil', 'dipinjam, dibatalkan, kedaluwarsa'],
    ['dipinjam', 'Sedang dipakai', 'selesai, terlambat'],
    ['terlambat', 'Melewati jam selesai', 'selesai'],
    ['selesai / ditolak / dibatalkan / kedaluwarsa', 'Status akhir', '-'],
], [4.5, 4.5, 6], caption='Tabel 2.2 Mesin status peminjaman (ditegakkan trigger)')
d.p('Pengajuan yang tidak diproses dalam 48 jam menjadi **kedaluwarsa**, dan pengajuan yang melewati jam selesai tanpa pengembalian ditandai **terlambat**. Kedua proses tersebut dijalankan oleh cron harian yang memanggil function PostgreSQL. Ketika suatu slot dilepas karena pembatalan, penolakan, atau kedaluwarsa, pengajuan pertama di daftar tunggu yang masih muat dinaikkan secara otomatis.')

d.h2('2.4 Arsitektur dan Teknologi')
d.table(['Lapisan', 'Teknologi', 'Peran'], [
    ['Antarmuka peminjam', 'Laravel Blade, Alpine.js, Tailwind CSS', 'Denah SVG interaktif, formulir pengajuan, status pengajuan'],
    ['Panel pengelola', 'Filament 3 (Livewire)', 'Antrean persetujuan, serah-terima, data master, laporan'],
    ['Aplikasi', 'Laravel 12, PHP 8.4', 'Membuat baris data, menerjemahkan SQLSTATE, memasang konteks keamanan per request'],
    ['Basis data', 'PostgreSQL 17', 'Constraint, trigger, function, Row Level Security, materialized view'],
    ['Infrastruktur', 'Vercel, Supabase, Vercel Cron', 'Hosting aplikasi, basis data dan penyimpanan berkas, tugas terjadwal harian'],
    ['Pengujian', 'Pest, skrip psql', '69 tes otomatis dan 10 skrip demonstrasi SQL'],
], [3.5, 4.5, 7], caption='Tabel 2.3 Arsitektur dan teknologi')
d.p('Aplikasi dapat diakses di https://sipinjam-fik.vercel.app. Setiap request web dijalankan di dalam satu transaksi dengan perintah `SET LOCAL ROLE sipinjam_app` dan `set_config(\'app.role\', …, true)` sehingga kebijakan Row Level Security berlaku untuk peran dan unit pengguna yang sedang masuk.')

# ================================================================ BAB III
d.h1('BAB III PERANCANGAN BASIS DATA')
d.h2('3.1 Entity Relationship Diagram')
d.p('ERD dihasilkan secara otomatis dari katalog basis data PostgreSQL yang berjalan menggunakan skrip `scripts/erd/build-erd-parts.py`, sehingga diagram selalu sesuai dengan basis data yang sebenarnya. Skema terdiri atas 22 tabel inti dengan 39 relasi. Agar mudah dibaca, ERD dibagi menjadi enam kelompok. Setiap diagram menampilkan seluruh kolom, tipe data, primary key (PK, merah), foreign key (FK, biru), dan unique key (UK). Tabel dari kelompok lain yang dirujuk ditampilkan sebagai tabel rujukan berwarna krem yang hanya memuat kolom id. Pada garis relasi, ujung bercabang berarti “banyak”, lingkaran berarti boleh kosong, dan label biru menunjukkan kolom foreign key. Tabel bawaan framework (sessions, cache, jobs, dan sejenisnya) tidak digambarkan.')
for no, (title, desc, alt) in enumerate([
    ('Pengelola dan lokasi', 'Kelompok pertama menjelaskan siapa yang mengelola dan di mana ruangnya. Gedung (buildings) memiliki banyak lantai (floors), dan lantai memiliki banyak ruang (rooms). Setiap ruang serta setiap laboran atau petugas TU (users) terhubung ke units sebagai unit pengelola; units juga dapat memiliki induk melalui parent_id. Kolom plan_json pada floors menyimpan denah yang digambar di aplikasi.',
     'ERD tabel units, users, buildings, floors, dan rooms'),
    ('Fasilitas dan aset', 'Kelompok kedua berisi isi ruang dan alat. room_facility adalah tabel penghubung banyak-ke-banyak antara ruang dan fasilitas beserta jumlahnya. Alat dibagi dua: assets untuk alat ber-nomor seri yang dipinjam satu per satu, dan asset_stocks untuk alat berjumlah seperti kabel HDMI. Keduanya memiliki unit pengelola dan lokasi simpan.',
     'ERD tabel facilities, room_facility, assets, dan asset_stocks'),
    ('Pengajuan dan persetujuan', 'Kelompok ketiga adalah inti peminjaman. Satu baris bookings berisi satu atau lebih booking_items, dan setiap item menunjuk ke ruang, aset, atau stok. Kolom period bertipe tstzrange menyimpan rentang waktu peminjaman. approvals menyimpan persetujuan per tingkat; pasangan booking_id dan level dibuat unik sehingga setiap tingkat hanya diputuskan sekali.',
     'ERD tabel bookings, booking_items, dan approvals'),
    ('Serah-terima, antrean, dan sanksi', 'Kelompok keempat mencatat apa yang terjadi setelah pengajuan disetujui. handovers menyimpan serah-terima dan pengembalian, termasuk kondisi barang dan menit keterlambatan. waitlists adalah antrean pengajuan yang menunggu slot kosong. penalty_points mencatat poin sanksi per pengguna yang dijumlahkan trigger untuk memblokir akun.',
     'ERD tabel handovers, waitlists, dan penalty_points'),
    ('Jadwal kuliah dan perawatan', 'Kelompok kelima berisi sumber pemakaian ruang selain peminjaman. course_schedules menyimpan jadwal kuliah mingguan per semester (semesters), dan academic_calendar_exceptions menyimpan libur, UTS, dan UAS yang meniadakan kuliah. maintenances menyimpan jadwal perawatan ruang atau aset beserta biayanya.',
     'ERD tabel semesters, academic_calendar_exceptions, course_schedules, dan maintenances'),
    ('Pengunci jadwal dan pendukung', 'Kelompok terakhir berisi occupancies, tabel pengunci jadwal. Setiap baris berasal dari salah satu sumber: kuliah, item peminjaman, atau perawatan, dan pasangan resource_key serta period dijaga exclusion constraint agar tidak beririsan. audit_logs dan rule_settings sengaja tidak memiliki foreign key: audit_logs menyimpan jejak perubahan dari berbagai tabel, sedangkan rule_settings menyimpan parameter aturan.',
     'ERD tabel occupancies, audit_logs, dan rule_settings'),
], start=1):
    d.h3(f'3.1.{no} ERD {no}: {title}')
    d.image(str(REPO / f'docs/erd/erd-{no}.png'), 14.0, f'Gambar 3.{no} ERD {no}: {title}', alt)
    d.p(desc)

d.h2('3.2 Daftar Tabel')
d.table(['No', 'Tabel', 'Fungsi'], table_list(), [1, 5, 9], caption='Tabel 3.1 Daftar tabel basis data')

d.h2('3.3 Kamus Data Tabel Utama')
d.p('Kamus data lengkap seluruh tabel, constraint, index, function, trigger, dan kebijakan RLS tersedia di `docs/kamus-data.md` yang juga dihasilkan otomatis dari skema. Berikut kamus data empat tabel yang menjadi inti proses peminjaman.')
for no, (tbl, title) in enumerate([
    ('rooms', 'rooms (ruang)'),
    ('bookings', 'bookings (pengajuan peminjaman)'),
    ('booking_items', 'booking_items (ruang/alat dalam pengajuan)'),
    ('occupancies', 'occupancies (pengunci jadwal)'),
], start=2):
    d.h3(f'3.3.{no - 1} Tabel {title}')
    d.table(['Kolom', 'Tipe', 'Null', 'Key', 'Keterangan'], columns(tbl), [3.2, 3.4, 1.3, 1.4, 5.7],
            caption=f'Tabel 3.{no} Kamus data tabel {tbl}', font_half_points=22)

d.h2('3.4 Integritas Data')
d.table(['Objek basis data', 'Jumlah', 'Contoh penggunaan'], [
    ['Tabel inti', '22', 'bookings, occupancies, rooms, approvals'],
    ['Foreign key', '42', 'booking_items.booking_id → bookings.id (ON DELETE CASCADE), bookings.user_id → users.id (RESTRICT)'],
    ['CHECK constraint', '40', 'Jenis ruang, kapasitas wajib untuk ruang yang bisa dipinjam, jam operasional peminjaman'],
    ['EXCLUDE constraint', '2', 'occupancies_no_overlap (anti-bentrok) dan semesters_no_overlap'],
    ['Trigger', '18', 'Mesin status, cek stok, persetujuan, serah-terima, sanksi, audit'],
    ['Function PL/pgSQL', '42', 'Termasuk 9 function laporan dan 9 function SECURITY DEFINER'],
    ['Policy Row Level Security', '17', 'FORCE ROW LEVEL SECURITY pada 8 tabel'],
    ['Materialized view', '2', 'mv_room_utilization dan mv_stock_demand'],
], [4.5, 2, 8.5], caption='Tabel 3.6 Ringkasan objek integritas data')

# ================================================================ BAB IV
d.h1('BAB IV IMPLEMENTASI SQL')
d.p('Bab ini menjelaskan fitur SQL yang digunakan, kebutuhan bisnis yang dipenuhi, dan potongan kode dari berkas migrasi. Setiap subbab diawali **penjelasan sederhana** dengan bahasa sehari-hari, lalu diikuti penjelasan teknis dan kodenya. Seluruh fitur dapat didemonstrasikan dengan skrip pada folder `database/sql-demo/` yang dijalankan di psql dan diakhiri ROLLBACK.')

d.h2('4.1 Exclusion Constraint Anti-Bentrok')
d.p('**Penjelasan sederhana.** Bayangkan satu buku jadwal bersama untuk semua ruang dan alat. Jadwal kuliah, peminjaman, dan perawatan semuanya otomatis ditulis ke buku ini. Basis data memegang satu aturan: ruang yang sama tidak boleh memiliki dua catatan pada jam yang tumpang tindih. Karena yang menolak adalah basis data itu sendiri, bentrok tidak mungkin terjadi walaupun dua orang menekan tombol kirim pada detik yang sama.')
d.p('Exclusion constraint hanya bekerja di dalam satu tabel, padahal bentrok dapat terjadi antara jadwal kuliah, item peminjaman, dan perawatan yang tersimpan di tabel berbeda. Karena itu seluruh pemakaian ruang dan aset ber-nomor seri ditulis oleh trigger ke satu tabel pengunci, **occupancies**. Kolom `resource_key` berisi “room:ID” atau “asset:ID”, dan kolom `period` bertipe `tstzrange`. Constraint EXCLUDE dengan indeks GiST (memerlukan extension btree_gist) menolak dua baris dengan resource yang sama dan rentang waktu yang beririsan.')
d.code('''CREATE EXTENSION IF NOT EXISTS btree_gist;

ALTER TABLE occupancies
  ADD CONSTRAINT occupancies_no_overlap
  EXCLUDE USING gist (resource_key WITH =, period WITH &&);''', caption='Kode 4.1 Exclusion constraint pada tabel occupancies')
d.p('Ketika pelanggaran terjadi, PostgreSQL mengembalikan SQLSTATE 23P01. Function `fn_occupy_booking_item` menangkap error tersebut dan menggantinya dengan pesan yang mudah dipahami, misalnya “R. Kelas 101 sudah terpakai (kuliah: …) pada 29-12-2026 07:00 – 09:30”. Karena dijaga oleh constraint, dua pengajuan yang dikirim pada detik yang sama tidak mungkin sama-sama lolos.')

d.h2('4.2 CHECK Constraint Jam Operasional')
d.p('**Penjelasan sederhana.** Seperti petugas yang memeriksa formulir sebelum diterima: setiap pengajuan diperiksa apakah jamnya berada di antara pukul 07.00 dan 21.00, berakhir pada hari yang sama, dan jamnya kelipatan 30 menit. Bila tidak, data tidak akan pernah tersimpan.')
d.p('Peminjaman hanya boleh berlangsung dalam satu hari antara pukul 07.00 dan 21.00 WIB dengan kelipatan 30 menit. Aturan ini ditulis sebagai CHECK constraint pada kolom `period` yang dikonversi ke zona waktu Asia/Jakarta.')
d.code('''ALTER TABLE bookings ADD CONSTRAINT bookings_operating_hours CHECK (
  (lower(period) AT TIME ZONE 'Asia/Jakarta')::date
    = (upper(period) AT TIME ZONE 'Asia/Jakarta')::date
  AND (lower(period) AT TIME ZONE 'Asia/Jakarta')::time >= '07:00'
  AND (upper(period) AT TIME ZONE 'Asia/Jakarta')::time <= '21:00'
  AND EXTRACT(minute FROM lower(period)
              AT TIME ZONE 'Asia/Jakarta')::int % 30 = 0
  AND EXTRACT(minute FROM upper(period)
              AT TIME ZONE 'Asia/Jakarta')::int % 30 = 0
);''', caption='Kode 4.2 CHECK constraint jam operasional')

d.h2('4.3 Pembentangan Jadwal Kuliah dengan generate_series')
d.p('**Penjelasan sederhana.** Jadwal kuliah cukup ditulis sekali, misalnya “setiap Senin pukul 07.00–09.30”. Basis data lalu membuat sendiri daftar tanggalnya selama satu semester dan melewati tanggal libur, UTS, atau UAS. Bila jadwal atau kalender diubah, daftar tanggal tersebut dibuat ulang secara otomatis.')
d.p('Jadwal kuliah disimpan sebagai pola mingguan (hari dan jam). Function `fn_expand_course_schedule` membentangkannya menjadi baris occupancies untuk setiap tanggal dalam semester menggunakan `generate_series`, mencocokkan hari dengan `EXTRACT(ISODOW)`, dan melewati tanggal libur, UTS, atau UAS dengan `NOT EXISTS`. Trigger menjalankan pembentangan ulang setiap kali jadwal atau kalender akademik berubah.')
d.code('''INSERT INTO occupancies (resource_key, room_id, source_type,
                         course_schedule_id, state, label, period)
SELECT 'room:' || cs.room_id, cs.room_id, 'kuliah', cs.id, 'kuliah',
       cs.course_name || COALESCE(' (' || cs.class_name || ')', ''),
       fn_wib_range(d::date, cs.starts_at, cs.ends_at)
FROM course_schedules cs
JOIN semesters s ON s.id = cs.semester_id
CROSS JOIN LATERAL generate_series(s.starts_on, s.ends_on,
                                   interval '1 day') AS d
WHERE cs.id = p_schedule_id
  AND EXTRACT(ISODOW FROM d) = cs.day_of_week
  AND NOT EXISTS (
      SELECT 1 FROM academic_calendar_exceptions e
      WHERE e.blocks_courses
        AND d::date BETWEEN e.starts_on AND e.ends_on);''', caption='Kode 4.3 Potongan fn_expand_course_schedule')

d.h2('4.4 Stok Alat dengan Advisory Lock')
d.p('**Penjelasan sederhana.** Alat berjumlah seperti kabel HDMI tidak memiliki nomor seri sehingga tidak dikunci satu per satu, melainkan dihitung jumlahnya. Agar dua pengajuan yang datang bersamaan tidak sama-sama mengambil stok terakhir, pengajuan untuk stok yang sama diproses bergiliran seperti antre di loket, lalu sisa stok pada jam tersebut dihitung sebelum pengajuan diterima.')
d.p('Alat berjumlah seperti kabel HDMI tidak bersifat eksklusif, sehingga tidak dapat dijaga oleh exclusion constraint. Function `fn_check_stock` mengunci stok dengan `pg_advisory_xact_lock` hingga akhir transaksi, lalu menjumlahkan pinjaman aktif yang waktunya beririsan. Bila permintaan melebihi sisa stok, function mengirim error dengan SQLSTATE khusus SPJ01.')
d.code('''PERFORM pg_advisory_xact_lock(hashtext('asset_stock:' || p_stock_id));

SELECT COALESCE(SUM(bi.quantity), 0) INTO v_used
FROM booking_items bi
JOIN bookings b ON b.id = bi.booking_id
WHERE bi.asset_stock_id = p_stock_id
  AND fn_booking_is_active(b.status)
  AND b.period && p_period;

IF v_used + p_qty > v_total THEN
  RAISE EXCEPTION
    'Stok "%" tidak cukup: tersisa % dari %, diminta %.',
    v_name, GREATEST(v_total - v_used, 0), v_total, p_qty
    USING ERRCODE = 'SPJ01';
END IF;''', caption='Kode 4.4 Potongan fn_check_stock')

d.h2('4.5 Trigger Mesin Status dan SQLSTATE Khusus')
d.p('**Penjelasan sederhana.** Status pengajuan berjalan seperti tahapan yang harus berurutan: diajukan, disetujui, dipinjam, lalu selesai. Basis data menolak perubahan yang melompat, misalnya dari Ditolak langsung ke Dipinjam. Setiap jenis penolakan diberi kode error sendiri (SPJ01–SPJ09) sehingga aplikasi dapat menampilkan pesan yang tepat kepada pengguna.')
d.p('Trigger BEFORE UPDATE pada tabel bookings memeriksa setiap perubahan status terhadap daftar transisi yang sah, serta memvalidasi kapasitas, status blokir akun, waktu lampau, dan keberadaan item. Setiap pelanggaran dikirim dengan kode SQLSTATE khusus sehingga aplikasi dapat menampilkan pesan yang tepat.')
d.code('''CREATE FUNCTION fn_booking_transition_allowed(p_from text, p_to text)
RETURNS boolean LANGUAGE sql IMMUTABLE AS $$
  SELECT p_from || '>' || p_to = ANY (ARRAY[
    'draft>diajukan', 'draft>dibatalkan', 'draft>kedaluwarsa',
    'diajukan>disetujui_1', 'diajukan>disetujui', 'diajukan>ditolak',
    'diajukan>dibatalkan', 'diajukan>kedaluwarsa',
    'disetujui_1>disetujui', 'disetujui_1>ditolak',
    'disetujui_1>dibatalkan', 'disetujui_1>kedaluwarsa',
    'disetujui>dipinjam', 'disetujui>dibatalkan',
    'disetujui>kedaluwarsa',
    'dipinjam>selesai', 'dipinjam>terlambat', 'terlambat>selesai'])
$$;''', caption='Kode 4.5 Daftar transisi status yang sah')
d.table(['SQLSTATE', 'Arti'], [
    ['23P01', 'Bentrok jadwal (exclusion constraint)'],
    ['SPJ01', 'Stok alat tidak cukup pada jam tersebut'],
    ['SPJ02', 'Akun diblokir karena poin sanksi'],
    ['SPJ03', 'Jumlah peserta melebihi kapasitas ruang'],
    ['SPJ04', 'Perubahan status atau item tidak sah'],
    ['SPJ05', 'Ruang/alat dikelola unit lain (satu pengajuan satu unit)'],
    ['SPJ06', 'Ruang/alat tidak dapat dipinjam'],
    ['SPJ07', 'Waktu mulai peminjaman sudah lewat'],
    ['SPJ08', 'Pengajuan tidak berisi ruang atau alat'],
    ['SPJ09', 'Pengguna bukan pihak yang berwenang menyetujui'],
], [3, 12], caption='Tabel 4.1 Kode SQLSTATE yang digunakan')

d.h2('4.6 Persetujuan Bertingkat')
d.p('**Penjelasan sederhana.** Untuk R. Seminar dan alat tertentu, persetujuan dilakukan dua tingkat: pengelola unit terlebih dahulu, lalu Wakil Dekan II. Basis data memastikan tingkat kedua baru dapat diputuskan setelah tingkat pertama disetujui, dan hanya oleh orang yang memang berwenang.')
d.p('Saat pengajuan berstatus diajukan, trigger AFTER pada bookings membuat baris approvals tingkat 1 dan, bila ruang atau alat memerlukan dua tingkat, tingkat 2. Trigger pada tabel approvals memastikan tingkat 2 hanya dapat diputuskan setelah tingkat 1 disetujui, alasan wajib diisi ketika menolak, dan pemberi keputusan memiliki wewenang (SPJ09) berdasarkan peran dan unit yang dibaca dari konteks sesi `fn_ctx_role()` dan `fn_ctx_unit_ids()`. Keputusan tersebut kemudian memperbarui status bookings menjadi disetujui_1, disetujui, atau ditolak.')

d.h2('4.7 Daftar Tunggu dengan FOR UPDATE SKIP LOCKED')
d.p('**Penjelasan sederhana.** Bila slot yang dipesan dilepas, pengajuan di daftar tunggu dinaikkan otomatis sesuai urutan. Bila dua petugas menekan “Proses berikutnya” bersamaan, baris yang sedang diambil satu petugas “ditandai”, sehingga petugas lain langsung mendapat pengajuan berikutnya tanpa harus menunggu dan tanpa memproses pengajuan yang sama dua kali.')
d.p('Ketika slot dilepas, function `fn_promote_waitlist` mencari pengajuan di daftar tunggu yang waktunya beririsan dan memakai item yang sama, lalu mencoba menaikkannya satu per satu di dalam subtransaksi. Klausa `FOR UPDATE SKIP LOCKED` memastikan dua proses yang berjalan bersamaan tidak mengambil antrean yang sama. Teknik yang sama digunakan tombol “Proses berikutnya” pada antrean persetujuan agar dua approver tidak memproses pengajuan yang sama.')
d.code('''FOR r IN
    SELECT w.id AS waitlist_id, w.booking_id
    FROM waitlists w
    JOIN bookings b ON b.id = w.booking_id
    JOIN bookings f ON f.id = p_freed_booking_id
    WHERE w.status = 'menunggu'
      AND b.status = 'draft'
      AND b.period && f.period
    ORDER BY w.created_at, w.id
    FOR UPDATE OF w SKIP LOCKED
LOOP
    BEGIN
        UPDATE bookings SET status = 'diajukan', updated_at = now()
        WHERE id = r.booking_id;
        RETURN r.booking_id;
    EXCEPTION WHEN exclusion_violation
                OR SQLSTATE 'SPJ01' OR SQLSTATE 'SPJ02'
                OR SQLSTATE 'SPJ03' OR SQLSTATE 'SPJ07' THEN
        -- masih bentrok / stok kurang / pemohon diblokir:
        -- coba antrean berikutnya
        CONTINUE;
    END;
END LOOP;
RETURN NULL;''', caption='Kode 4.6 Potongan fn_promote_waitlist')

d.h2('4.8 Sanksi Poin dan Blokir Otomatis')
d.p('**Penjelasan sederhana.** Saat pengembalian dicatat, basis data otomatis menambah poin bila terlambat (3 poin) atau ada kerusakan (5 poin). Bila total poin seseorang dalam 90 hari mencapai 10, akunnya diblokir 30 hari. Angka-angka aturan ini disimpan di tabel pengaturan sehingga dapat diubah tanpa mengubah program.')
d.p('Pada saat pengembalian, trigger handovers menghitung menit keterlambatan. Keterlambatan lebih dari 15 menit menambah 3 poin dan kerusakan menambah 5 poin ke tabel penalty_points. Trigger berikut menjumlahkan poin dalam 90 hari terakhir dan memblokir akun selama 30 hari bila total mencapai 10 poin. Seluruh angka tersebut disimpan di tabel rule_settings sehingga dapat diubah tanpa mengubah kode.')
d.code('''SELECT COALESCE(SUM(points), 0) INTO v_points
FROM penalty_points
WHERE user_id = NEW.user_id
  AND created_at >= now()
      - make_interval(days => fn_rule('block_window_days'));

IF v_points >= fn_rule('block_threshold') THEN
    UPDATE users
    SET blocked_until = GREATEST(
            COALESCE(blocked_until, now()),
            now() + make_interval(
                days => fn_rule('block_duration_days')))
    WHERE id = NEW.user_id;
END IF;''', caption='Kode 4.7 Potongan fn_trg_penalty_points_block')

d.h2('4.9 Row Level Security')
d.p('**Penjelasan sederhana.** Ibarat filter yang dipasang langsung di basis data: laboran hanya dapat melihat peminjaman laboratoriumnya, TU hanya ruang yang dikelolanya, dan mahasiswa hanya pengajuannya sendiri. Karena filter ini ada di basis data, data tetap terlindungi walaupun tampilan aplikasi keliru menampilkan data.')
d.p('Pemilik tabel dan superuser secara default melewati RLS. Oleh karena itu aplikasi menjalankan setiap request sebagai role `sipinjam_app` yang tidak memiliki hak BYPASSRLS, dan setiap tabel diberi `FORCE ROW LEVEL SECURITY`. Konteks pengguna disimpan dengan `set_config(..., true)` yang hanya berlaku dalam transaksi berjalan, sehingga aman digunakan bersama connection pooler. Laboran dan TU hanya dapat melihat pengajuan unitnya, peminjam hanya pengajuannya sendiri, sedangkan pimpinan dan superadmin melihat seluruh data.')
d.code('''ALTER TABLE bookings ENABLE ROW LEVEL SECURITY;
ALTER TABLE bookings FORCE ROW LEVEL SECURITY;

CREATE POLICY bookings_scope ON bookings FOR ALL
USING (
    fn_ctx_sees_all()
    OR user_id = fn_ctx_user_id()
    OR (fn_ctx_role() IN ('laboran', 'tu')
        AND unit_id = ANY (fn_ctx_unit_ids()))
)
WITH CHECK (
    fn_ctx_sees_all()
    OR user_id = fn_ctx_user_id()
    OR (fn_ctx_role() IN ('laboran', 'tu')
        AND unit_id = ANY (fn_ctx_unit_ids()))
);''', caption='Kode 4.8 Kebijakan RLS pada tabel bookings')

d.h2('4.10 Audit Log Otomatis')
d.p('**Penjelasan sederhana.** Setiap perubahan penting dicatat otomatis seperti rekaman CCTV data: kapan terjadi, siapa yang mengubah, dan kolom apa saja yang berubah. Catatan ini hanya dapat dibaca dan tidak dapat diubah dari aplikasi.')
d.p('Trigger generik `fn_trg_audit` dipasang pada tabel bookings, approvals, handovers, maintenances, waitlists, dan penalty_points. Trigger mengubah baris lama dan baru menjadi JSON dengan `to_jsonb`, lalu menyimpan hanya kolom yang berubah menggunakan `jsonb_each`, beserta pelaku yang diambil dari konteks sesi.')
d.code('''v_old := to_jsonb(OLD);
v_new := to_jsonb(NEW);

SELECT jsonb_object_agg(key, value) INTO v_changes
FROM jsonb_each(v_new)
WHERE key NOT IN ('updated_at')
  AND (v_old -> key) IS DISTINCT FROM value;''', caption='Kode 4.9 Potongan fn_trg_audit')

d.h2('4.11 Materialized View dan Function Laporan')
d.p('**Penjelasan sederhana.** Agar laporan cepat dibuka, ringkasan pemakaian ruang dan permintaan alat disimpan seperti buku rekap, sehingga laporan tidak perlu menghitung ulang seluruh data setiap kali dibuka. Rekap diperbarui setiap malam atau saat tombol “Perbarui data” ditekan. Fungsi peringkat, median, dan subtotal (window function) digunakan untuk menyusun isi laporan.')
d.p('Laporan tidak menghitung ulang seluruh tabel occupancies setiap kali dibuka. Materialized view `mv_room_utilization` memecah setiap pemakaian ruang menjadi menit per ruang, tanggal, dan jam, sedangkan `mv_stock_demand` merangkum permintaan alat berjumlah. Keduanya memiliki unique index sehingga dapat di-refresh dengan `REFRESH MATERIALIZED VIEW CONCURRENTLY` tanpa mengunci pembaca, yang dijalankan cron harian dan tombol “Perbarui data”.')
d.code('''CREATE MATERIALIZED VIEW mv_room_utilization AS
WITH hours AS (
    SELECT o.room_id, o.source_type, slot AS slot_start,
           tstzrange(slot, slot + interval '1 hour', '[)')
             * o.period AS overlap
    FROM occupancies o
    CROSS JOIN LATERAL generate_series(
        date_trunc('hour',
                   lower(o.period) AT TIME ZONE 'Asia/Jakarta')
            AT TIME ZONE 'Asia/Jakarta',
        upper(o.period) - interval '1 second',
        interval '1 hour') AS slot
    WHERE o.room_id IS NOT NULL AND o.state <> 'menunggu'
)
SELECT room_id,
       (slot_start AT TIME ZONE 'Asia/Jakarta')::date AS slot_date,
       EXTRACT(HOUR FROM slot_start
               AT TIME ZONE 'Asia/Jakarta')::smallint AS slot_hour,
       source_type,
       SUM(EXTRACT(EPOCH FROM upper(overlap) - lower(overlap))
           / 60)::integer AS minutes
FROM hours
WHERE NOT isempty(overlap)
GROUP BY 1, 2, 3, 4;''', caption='Kode 4.10 Materialized view mv_room_utilization (disederhanakan)')
d.p('Sembilan laporan diimplementasikan sebagai function PostgreSQL dengan parameter periode dan unit. Function tersebut menggunakan CTE, `RANK()` dan `DENSE_RANK()`, `mode() WITHIN GROUP` untuk jam puncak, `percentile_cont` untuk median dan persentil 90 lama persetujuan, `SUM() OVER` untuk biaya kumulatif, `FILTER` untuk agregasi bersyarat, serta `GROUPING SETS` untuk subtotal dan total. Untuk laboran dan TU, parameter unit dikunci di sisi server sehingga pembatasan data terjadi di query.')
d.p('Dua laporan terakhir berupa daftar, bukan rekap. `fn_report_booking_history` menghasilkan satu baris per pengajuan dan menggabungkan ruang atau alat serta pemberi keputusan dengan `string_agg` dalam subquery berkorelasi. `fn_report_course_schedule` memilih jadwal dari semester yang beririsan dengan periode laporan menggunakan operator `&&` pada `daterange`, lalu menghitung pertemuan langsung dari tabel occupancies sehingga tanggal libur, UTS, dan UAS otomatis tidak terhitung. Seluruh function laporan bersifat SECURITY INVOKER sehingga Row Level Security tetap membatasi baris sesuai peran pemanggil.')

d.code('''SELECT RANK() OVER (ORDER BY course_h + booking_h DESC),
       code, name, floor_name, capacity,
       available::numeric, round(course_h, 1), round(booking_h, 1),
       round(maintenance_h, 1),
       round(100.0 * (course_h + booking_h)
             / NULLIF(available, 0), 1),
       CASE WHEN peak IS NULL THEN '-'
            ELSE lpad(peak::text, 2, '0') || '.00' END
FROM totals
ORDER BY 1, code;
-- totals: SUM(minutes) FILTER (WHERE source_type = 'kuliah') ...,
--         mode() WITHIN GROUP (ORDER BY slot_hour) AS peak''', caption='Kode 4.11 Potongan fn_report_room_utilization')

d.h2('4.12 Ringkasan Fitur SQL')
d.table(['Kebutuhan bisnis', 'Teknik SQL', 'Skrip demo'], [
    ['Tidak ada bentrok ruang/alat', 'EXCLUDE USING gist + tstzrange', '01_anti_bentrok.sql'],
    ['Jadwal kuliah mingguan', 'generate_series, EXTRACT(ISODOW), NOT EXISTS', '02_generate_series_jadwal.sql'],
    ['Stok alat berjumlah', 'pg_advisory_xact_lock + SUM beririsan', '03_stok_berjumlah.sql'],
    ['Daftar tunggu otomatis', 'SECURITY DEFINER, subtransaksi, SKIP LOCKED', '04_waitlist_otomatis.sql'],
    ['Sanksi dan blokir', 'Trigger berantai, rule_settings', '05_sanksi_blokir.sql'],
    ['Akses per unit', 'Row Level Security + FORCE + SET LOCAL ROLE', '06_rls_per_unit.sql'],
    ['Pemrosesan bersamaan', 'FOR UPDATE SKIP LOCKED (dua sesi)', '07_concurrency_skip_locked.sql'],
    ['Laporan cepat', 'Materialized view + REFRESH CONCURRENTLY', '08_materialized_view_laporan.sql'],
    ['Peringkat, median, subtotal', 'CTE, RANK, percentile_cont, GROUPING SETS', '09_window_cte_laporan.sql'],
    ['Jejak perubahan', 'Trigger audit, to_jsonb, jsonb_each', '10_audit_log.sql'],
    ['Arsip riwayat dan jadwal', 'string_agg, subquery berkorelasi, daterange &&', 'Menu Laporan'],
], [4.6, 5.6, 4.8], caption='Tabel 4.2 Ringkasan kebutuhan bisnis, teknik SQL, dan skrip demonstrasi', font_half_points=22)

# ================================================================ BAB V
d.h1('BAB V IMPLEMENTASI ANTARMUKA')
d.p('Seluruh tangkapan layar pada bab ini diambil dari aplikasi yang berjalan di https://sipinjam-fik.vercel.app menggunakan akun demo. Tanggal yang ditampilkan pada denah adalah Selasa, 29 Desember 2026, yaitu hari kuliah pada data contoh semester berjalan.')

d.h2('5.1 Beranda dan Denah Interaktif')
d.p('Beranda dirancang sebagai papan informasi gedung. Panel kiri berisi pemilih lantai bergaya tombol lift beserta jumlah ruang kosong, legenda status yang sekaligus berfungsi sebagai filter, filter ruang, dan daftar ruang. Bagian tengah menampilkan denah lantai, dan strip waktu di bawahnya menunjukkan kepadatan gedung per 30 menit dengan penanda jam yang dapat digeser. Ketika sebuah ruang dipilih, panel kanan menampilkan kapasitas, pengelola, fasilitas, jadwal ruang pada hari itu, dan tombol Ajukan peminjaman.')
d.image(str(SHOT / '01-beranda-denah.png'), 14.0, 'Gambar 5.1 Beranda: denah Lantai 2 pukul 10.00 dengan Lab. INSYDE terpilih',
        'Beranda SIPinjam FIK menampilkan denah Lantai 2 dengan Lab. INSYDE terpilih')
d.p('Status ruang ditunjukkan dengan kombinasi warna, pola, dan teks: putih berbingkai hijau berarti kosong, biru bergaris berarti sedang kuliah, merah berarti dipinjam, kuning berbingkai putus-putus berarti menunggu persetujuan, dan abu-abu berarti tidak dapat dipinjam. Gambar 5.2 memperlihatkan legenda yang digunakan sebagai filter sehingga hanya ruang kosong yang ditonjolkan.')
d.image(str(SHOT / '03-filter-status.png'), 14.0, 'Gambar 5.2 Filter status “Kosong” pada denah Lantai 3',
        'Denah Lantai 3 dengan filter status Kosong aktif; R. Seminar dan R. Kelas 303 ditonjolkan')

d.h2('5.2 Halaman Masuk')
d.p('Semua peran masuk melalui satu halaman yang sama menggunakan email dan kata sandi. Peminjam diarahkan ke halaman Pengajuan saya, sedangkan pengelola diarahkan ke panel. Membuka alamat panel tanpa masuk maupun keluar dari panel juga kembali ke halaman ini. Bila akun peminjam membuka alamat panel, aplikasi menampilkan penjelasan bahwa akun tersebut tidak memiliki akses beserta tombol untuk keluar dan masuk dengan akun lain. Daftar akun demo yang dapat diklik untuk mengisi formulir dapat ditampilkan untuk keperluan demonstrasi melalui pengaturan `SIPINJAM_SHOW_DEMO_ACCOUNTS`; pada production daftar tersebut disembunyikan.')
d.image(str(SHOT / '04-masuk.png'), 14.0, 'Gambar 5.3 Halaman masuk', 'Halaman Masuk SIPinjam FIK berisi isian email dan kata sandi')

d.h2('5.3 Pengajuan Peminjaman')
d.p('Formulir pengajuan terdiri atas tiga bagian: waktu, ruang dan alat, serta kegiatan. Panel ringkasan di sebelah kanan menampilkan ruang, tanggal, jam, pengelola, kapasitas, dan alur persetujuan, sekaligus memeriksa ketersediaan secara langsung. Pada Gambar 5.4, R. Kelas 101 pada pukul 08.00–10.00 bentrok dengan dua jadwal kuliah sehingga tombol kirim dinonaktifkan dan sistem menawarkan jam kosong terdekat serta pilihan daftar tunggu. Walaupun pemeriksaan ini dilakukan di antarmuka, keputusan akhir tetap diambil oleh basis data saat pengajuan dikirim.')
d.image(str(SHOT / '05-form-bentrok.png'), 14.0, 'Gambar 5.4 Formulir pengajuan yang bentrok dengan jadwal kuliah',
        'Formulir Ajukan peminjaman R. Kelas 101 yang bentrok dengan dua jadwal kuliah')
d.p('Halaman “Pengajuan saya” menampilkan poin sanksi 90 hari terakhir, status akun, dan daftar pengajuan. Gambar 5.5 memperlihatkan akun mahasiswa yang diblokir karena poin sanksinya telah mencapai batas.')
d.image(str(SHOT / '06-pengajuan-saya.png'), 14.0, 'Gambar 5.5 Halaman Pengajuan saya dengan poin sanksi dan status akun',
        'Halaman Pengajuan saya milik akun mahasiswa kedua')
d.p('Detail pengajuan menampilkan status sebagai tahapan. Pada Gambar 5.6, pengajuan R. Seminar memerlukan dua tingkat persetujuan: Tata Usaha FIK sudah menyetujui dan Wakil Dekan II sedang menunggu. Pengajuan yang masih dapat dibatalkan memiliki tombol pembatalan dengan dialog konfirmasi.')
d.image(str(SHOT / '07-detail-tahapan.png'), 14.0, 'Gambar 5.6 Detail pengajuan dengan tahapan persetujuan',
        'Detail pengajuan Kuliah tamu industri di R. Seminar dengan tahapan persetujuan')

d.h2('5.4 Halaman Panduan')
d.p('Halaman panduan menjelaskan empat langkah peminjaman, arti warna pada denah, dan jam operasional, sehingga pengguna baru dapat memahami cara meminjam tanpa bantuan petugas.')
d.image(str(SHOT / '08-panduan.png'), 14.0, 'Gambar 5.7 Halaman panduan meminjam', 'Halaman Panduan meminjam')

d.h2('5.5 Panel Pengelola')
d.p('Dasbor panel menampilkan ringkasan sesuai peran pengguna: jumlah pengajuan yang menunggu persetujuannya, peminjaman hari ini, peminjaman yang sedang berlangsung, keterlambatan, dan perawatan aktif. Data yang tampil telah dibatasi oleh Row Level Security sesuai unit pengguna.')
d.image(str(SHOT / '09-dasbor-tu.png'), 14.0, 'Gambar 5.8 Dasbor panel untuk Tata Usaha', 'Dasbor panel pengelola untuk Tata Usaha')
d.p('Menu Antrean persetujuan berisi pengajuan yang menjadi wewenang pengguna. Petugas dapat menyetujui atau menolak setiap baris, atau menekan “Proses berikutnya” untuk mengambil pengajuan terlama yang tidak sedang diproses approver lain (FOR UPDATE SKIP LOCKED).')
d.image(str(SHOT / '10-antrean.png'), 14.0, 'Gambar 5.9 Antrean persetujuan', 'Halaman Antrean persetujuan di panel pengelola')
d.p('Halaman detail peminjaman menampilkan data pengajuan, ruang dan alat yang dipinjam, serta tombol sesuai statusnya. Pada Gambar 5.10, peminjaman berstatus “Sedang dipinjam” sehingga tersedia tombol Pengembalian untuk mencatat kondisi barang; keterlambatan dan poin sanksi dihitung oleh trigger.')
d.image(str(SHOT / '11-detail-peminjaman.png'), 14.0, 'Gambar 5.10 Detail peminjaman dengan tombol Pengembalian',
        'Halaman detail peminjaman PJM-AE939B50 berstatus Sedang dipinjam')
d.p('Panel juga menyediakan denah gedung yang sama dengan situs peminjam sehingga petugas dapat memantau pemakaian ruang secara langsung.')
d.image(str(SHOT / '12-denah-admin.png'), 14.0, 'Gambar 5.11 Denah gedung di panel pengelola', 'Halaman Denah gedung di panel pengelola')

d.h2('5.6 Laporan')
d.p('Menu Laporan berisi sembilan laporan: utilisasi ruang, heatmap utilisasi, permintaan versus stok alat, lama persetujuan, keterlambatan dan kerusakan, biaya perawatan, rekap peminjaman, riwayat peminjaman, serta jadwal kuliah. Setiap laporan dapat diatur periode dan unitnya, dipratinjau dalam bentuk PDF maupun Excel, lalu diunduh. Pratinjau dan berkas unduhan berasal dari function PostgreSQL yang sama.')
d.image(str(SHOT / '13-laporan-heatmap.png'), 14.0, 'Gambar 5.12 Laporan heatmap utilisasi (pratinjau Excel)',
        'Laporan Heatmap Utilisasi dengan pratinjau Excel')
d.image(str(SHOT / '14-laporan-utilisasi.png'), 14.0, 'Gambar 5.13 Laporan utilisasi ruang (pratinjau Excel)',
        'Laporan Utilisasi Ruang dengan pratinjau Excel')
d.p('Laporan riwayat peminjaman berisi satu baris untuk setiap pengajuan beserta ruang atau alat, status, dan pemberi keputusan, sehingga dapat diunduh sebagai arsip. Laporan jadwal kuliah berisi jadwal mingguan per ruang beserta jumlah pertemuan pada periode terpilih, dengan tanggal libur, UTS, dan UAS sudah dilewati.')
d.image(str(SHOT / '18-laporan-riwayat.png'), 14.0, 'Gambar 5.14 Laporan riwayat peminjaman (pratinjau Excel)',
        'Laporan Riwayat Peminjaman dengan pratinjau Excel')
d.image(str(SHOT / '19-laporan-jadwal.png'), 14.0, 'Gambar 5.15 Laporan jadwal kuliah (pratinjau Excel)',
        'Laporan Jadwal Kuliah dengan pratinjau Excel')

d.h2('5.7 Data Master dan Audit Log')
d.p('Data master seperti jadwal kuliah dikelola melalui panel dan dapat diimpor dari berkas CSV. Baris hasil impor ditandai terverifikasi, dan jadwal yang bentrok ditolak oleh basis data serta dicantumkan pada daftar baris gagal. Setiap perubahan penting tercatat di Audit Log yang hanya dapat dibaca oleh pimpinan dan superadmin.')
d.image(str(SHOT / '15-jadwal-kuliah.png'), 14.0, 'Gambar 5.16 Pengelolaan jadwal kuliah dengan impor CSV', 'Halaman Jadwal Kuliah di panel pengelola')
d.image(str(SHOT / '16-audit-log.png'), 14.0, 'Gambar 5.17 Audit log perubahan data', 'Halaman Audit Log di panel pengelola')

d.h2('5.8 Tampilan pada Perangkat Seluler')
d.p('Seluruh halaman dirancang responsif. Pada ponsel, denah tampil penuh dengan pemilih lantai di bagian atas dan detail ruang muncul dari bawah layar, sedangkan antrean persetujuan diringkas menjadi kegiatan, waktu, dan tombol keputusan sehingga petugas dapat menyetujui pengajuan dari ponsel.')
d.image(str(SHOT / '02-beranda-hp.png'), 6.0, 'Gambar 5.18 Beranda dan detail ruang pada ponsel', 'Beranda SIPinjam FIK pada lebar layar ponsel')
d.image(str(SHOT / '17-antrean-hp.png'), 6.0, 'Gambar 5.19 Antrean persetujuan pada ponsel', 'Antrean persetujuan pada lebar layar ponsel')

# ================================================================ BAB VI
d.h1('BAB VI PENGUJIAN')
d.h2('6.1 Pengujian Otomatis')
d.p('Aplikasi diuji dengan 69 tes otomatis menggunakan framework Pest yang dijalankan terhadap basis data PostgreSQL. Tes mencakup penolakan pengajuan yang bentrok dengan jadwal kuliah, pembentangan jadwal kuliah dengan generate_series, hari libur yang membuka slot kuliah, pemeriksaan stok alat, batas kapasitas ruang, jam operasional, transisi status yang tidak sah, daftar tunggu yang naik otomatis ketika pemegang slot membatalkan, sanksi poin yang memblokir akun, pembatasan akses Row Level Security antarpeminjam dan antarunit, persetujuan bertingkat, penguncian unit pada laporan, kesesuaian isi berkas Excel dengan pratinjau, serta batas percobaan login per akun. Seluruh tes lulus.')
d.h2('6.2 Skrip Demonstrasi SQL')
d.p('Sepuluh skrip pada folder `database/sql-demo/` mendemonstrasikan setiap fitur basis data secara langsung di psql. Setiap skrip diakhiri ROLLBACK sehingga tidak mengubah data. Skrip nomor 07 dijalankan pada dua sesi psql secara bersamaan untuk memperlihatkan perilaku `SKIP LOCKED` dan advisory lock.')
d.code('''psql -d <nama_database> -f database/sql-demo/01_anti_bentrok.sql''', caption='Kode 6.1 Contoh menjalankan skrip demonstrasi')
d.h2('6.3 Pengujian pada Lingkungan Production')
d.p('Aplikasi dipasang di Vercel dengan basis data PostgreSQL 17 di Supabase. Setelah pemasangan dilakukan pengujian langsung: beranda dan denah tampil dengan status ruang yang benar pada jam kuliah, login seluruh peran berhasil, pengajuan yang bentrok dengan jadwal kuliah ditolak oleh basis data dengan pesan yang jelas, serta halaman panel dan laporan dapat dibuka. Pengujian juga menemukan dan memperbaiki beberapa masalah khas lingkungan production, antara lain jumlah permintaan data denah yang terlalu banyak sehingga menyentuh batas permintaan; setelah dioptimalkan, satu kali membuka beranda hanya membutuhkan satu permintaan data per tanggal.')

# ================================================================ BAB VII
d.h1('BAB VII PENUTUP')
d.h2('7.1 Kesimpulan')
d.bullets([
    'SIPinjam FIK berhasil mencegah bentrok pemakaian ruang dan alat antara jadwal kuliah, peminjaman, dan perawatan melalui satu tabel pengunci (occupancies) dengan exclusion constraint, sehingga aturan tetap terjaga walaupun pengajuan dikirim bersamaan.',
    'Alur persetujuan bertingkat, daftar tunggu, serah-terima, dan sanksi poin berjalan otomatis melalui trigger dan function PL/pgSQL dengan kode error khusus yang diterjemahkan menjadi pesan yang jelas bagi pengguna.',
    'Row Level Security dengan role aplikasi tanpa hak bypass memastikan setiap pengelola hanya dapat mengakses data unitnya.',
    'Materialized view dan function laporan dengan window function menyediakan informasi utilisasi ruang dan permintaan alat yang dapat digunakan pimpinan untuk perencanaan.',
])
d.h2('7.2 Saran')
d.bullets([
    'Melakukan verifikasi data di lapangan, yaitu kapasitas, fasilitas, jadwal kuliah resmi, dan inventaris alat, lalu memasukkannya melalui fitur impor CSV.',
    'Menambahkan gedung lain di lingkungan FIK; skema telah mendukung banyak gedung sehingga cukup menambah data denah dan ruang.',
    'Mengintegrasikan jadwal kuliah dan akun pengguna dengan SIAKAD.',
    'Menambahkan notifikasi email atau WhatsApp untuk perubahan status serta kode QR untuk mempercepat serah-terima.',
])

# ================================================================ Pustaka
d.h1('DAFTAR PUSTAKA')
for ref in [
    'Filament. (2026). *Filament documentation, version 3.x*. Diakses dari https://filamentphp.com/docs',
    'Laravel. (2026). *Laravel documentation, version 12.x*. Diakses dari https://laravel.com/docs/12.x',
    'PostgreSQL Global Development Group. (2026). *PostgreSQL 17 documentation: Constraints*, *Exclusion Constraints*. Diakses dari https://www.postgresql.org/docs/17/ddl-constraints.html',
    'PostgreSQL Global Development Group. (2026). *PostgreSQL 17 documentation: Range Types*. Diakses dari https://www.postgresql.org/docs/17/rangetypes.html',
    'PostgreSQL Global Development Group. (2026). *PostgreSQL 17 documentation: Row Security Policies*. Diakses dari https://www.postgresql.org/docs/17/ddl-rowsecurity.html',
    'PostgreSQL Global Development Group. (2026). *PostgreSQL 17 documentation: Explicit Locking* dan *SELECT — The Locking Clause*. Diakses dari https://www.postgresql.org/docs/17/explicit-locking.html',
    'PostgreSQL Global Development Group. (2026). *PostgreSQL 17 documentation: Materialized Views*. Diakses dari https://www.postgresql.org/docs/17/rules-materializedviews.html',
    'PostgreSQL Global Development Group. (2026). *PostgreSQL 17 documentation: Window Functions*. Diakses dari https://www.postgresql.org/docs/17/tutorial-window.html',
    'Supabase. (2026). *Supabase documentation: Database*. Diakses dari https://supabase.com/docs/guides/database',
]:
    d.p(ref, style='Reference')

# ================================================================ Lampiran
d.h1('LAMPIRAN')
d.h2('Lampiran A. Alamat Aplikasi dan Kode Sumber')
d.table(['Keterangan', 'Alamat'], [
    ['Situs peminjam', 'https://sipinjam-fik.vercel.app'],
    ['Panel pengelola', 'https://sipinjam-fik.vercel.app/admin'],
    ['Panduan meminjam', 'https://sipinjam-fik.vercel.app/panduan'],
    ['Kode sumber', 'https://github.com/radhitchocs/rendara'],
], [4.5, 10.5], caption='Tabel A.1 Alamat aplikasi dan kode sumber')
d.p('Petunjuk penggunaan setiap menu dijelaskan secara rinci pada dokumen terpisah, yaitu Buku Petunjuk Penggunaan SIPinjam FIK.')

d.h2('Lampiran B. Akun Uji per Peran')
d.p('Akun berikut tersedia pada production untuk mencoba setiap peran. Kata sandi akun uji tidak dicantumkan pada laporan ini dan diberikan langsung oleh kelompok.')
d.table(['Peran', 'Email', 'Unit / keterangan'], [
    ['Superadmin', 'superadmin@sipinjam.test', 'Seluruh data'],
    ['Pimpinan (Wakil Dekan II)', 'pimpinan@sipinjam.test', 'Persetujuan tingkat 2, laporan, audit log'],
    ['Tata Usaha', 'tu@sipinjam.test', 'TU FIK: ruang kelas dan R. Seminar'],
    ['Laboran', 'laboran@sipinjam.test', 'Laboratorium INSYDE'],
    ['Laboran', 'laboran.sainsdata@sipinjam.test', 'Laboratorium Sains Data'],
    ['Dosen', 'dosen@sipinjam.test', 'Peminjam'],
    ['Ormawa', 'ormawa@sipinjam.test', 'Peminjam (Himpunan Mahasiswa Informatika)'],
    ['Mahasiswa', 'mahasiswa@sipinjam.test', 'Peminjam'],
    ['Mahasiswa', 'mahasiswa2@sipinjam.test', 'Peminjam dengan poin sanksi (akun diblokir)'],
], [3.4, 6.6, 5.0], caption='Tabel B.1 Akun uji per peran', font_half_points=22)

d.h2('Lampiran C. Daftar Skrip Demonstrasi SQL')
d.table(['Skrip', 'Fitur yang didemonstrasikan'], [
    ['`01_anti_bentrok.sql`', 'Exclusion constraint (GiST + tstzrange) menolak pemakaian ruang yang bentrok'],
    ['`02_generate_series_jadwal.sql`', 'Jadwal kuliah mingguan dibentangkan menjadi slot nyata dengan generate_series'],
    ['`03_stok_berjumlah.sql`', 'Trigger dan advisory lock mencegah peminjaman alat melebihi stok'],
    ['`04_waitlist_otomatis.sql`', 'Daftar tunggu naik otomatis ketika slot dilepas'],
    ['`05_sanksi_blokir.sql`', 'Poin sanksi keterlambatan/kerusakan dan blokir akun otomatis'],
    ['`06_rls_per_unit.sql`', 'Row Level Security membatasi data per unit pengelola'],
    ['`07_concurrency_skip_locked.sql`', 'FOR UPDATE SKIP LOCKED dan advisory lock pada dua sesi bersamaan'],
    ['`08_materialized_view_laporan.sql`', 'Materialized view laporan dan REFRESH CONCURRENTLY'],
    ['`09_window_cte_laporan.sql`', 'Window function, CTE, percentile, dan GROUPING SETS pada function laporan'],
    ['`10_audit_log.sql`', 'Audit log otomatis melalui trigger'],
], [7.4, 7.6], caption='Tabel C.1 Skrip demonstrasi SQL pada folder database/sql-demo', font_half_points=22)

import json, os
pages_file = os.environ.get('TOC_PAGES')
if pages_file and os.path.exists(pages_file):
    d.toc_pages = json.load(open(pages_file))
json.dump(d.anchors, open(os.environ.get('HEADINGS_OUT', '/dev/null'), 'w'))
OUT.parent.mkdir(parents=True, exist_ok=True)
d.save(str(OUT), 'Laporan Akhir SIPinjam FIK', 'Kelompok 7')
print('wrote', OUT)
