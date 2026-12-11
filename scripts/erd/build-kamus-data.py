#!/usr/bin/env python3
"""Bangun docs/kamus-data.md dari skema database hasil migrasi (kolom, constraint, index, function, trigger).

    python3 scripts/erd/build-kamus-data.py [nama_database]     # default: rendara

Keterangan kolom diambil dari kamus di bawah; kolom tanpa keterangan tetap tercantum.
"""

import subprocess
import sys
from pathlib import Path

DB = sys.argv[1] if len(sys.argv) > 1 else 'rendara'
OUT = Path(__file__).resolve().parents[2] / 'docs' / 'kamus-data.md'

TABLES = {
    'units': 'Unit pengelola (fakultas, TU, pimpinan, prodi, laboratorium); pemilik ruang & aset',
    'users': 'Akun: peminjam (mahasiswa, ormawa, dosen) dan pengelola (laboran, TU, pimpinan, superadmin)',
    'buildings': 'Gedung beserta jam operasional',
    'floors': 'Lantai + denah (plan_json) yang dibaca renderer denah',
    'rooms': 'Ruang; bisa/tidak dipinjam, kapasitas, tingkat persetujuan, status verifikasi lapangan',
    'facilities': 'Master fasilitas ruang',
    'room_facility': 'Fasilitas yang ada di tiap ruang (+ jumlah)',
    'assets': 'Alat ber-nomor seri — satu unit untuk satu peminjam per waktu',
    'asset_stocks': 'Alat berjumlah (mis. kabel HDMI) — total pinjaman beririsan ≤ stok',
    'semesters': 'Semester; tidak boleh beririsan, hanya satu aktif',
    'academic_calendar_exceptions': 'Libur/UTS/UAS yang meniadakan jadwal kuliah',
    'course_schedules': 'Jadwal kuliah mingguan; dibentangkan ke occupancies',
    'bookings': 'Pengajuan peminjaman (mesin status ditegakkan trigger)',
    'booking_items': 'Ruang/aset/stok dalam satu pengajuan (satu unit pengelola)',
    'approvals': 'Persetujuan bertingkat (1: pengelola, 2: pimpinan)',
    'handovers': 'Serah-terima & pengembalian, keterlambatan, kerusakan',
    'waitlists': 'Antrean pengajuan; dinaikkan otomatis saat slot dilepas',
    'penalty_points': 'Poin sanksi; total ≥ ambang memblokir akun',
    'maintenances': 'Perawatan ruang/aset; ikut mengunci jadwal',
    'occupancies': 'Pengunci jadwal tunggal: slot kuliah, item peminjaman, perawatan (EXCLUDE)',
    'audit_logs': 'Jejak perubahan otomatis (trigger)',
    'rule_settings': 'Parameter aturan bisnis (poin sanksi, ambang blokir, batas persetujuan)',
}

COLUMNS = {
    'id': 'Kunci utama', 'code': 'Kode unik', 'name': 'Nama', 'created_at': 'Waktu dibuat (UTC)', 'updated_at': 'Waktu diubah (UTC)',
    'unit_id': 'Unit pengelola', 'room_id': 'Ruang', 'asset_id': 'Aset ber-nomor seri', 'asset_stock_id': 'Stok alat berjumlah',
    'booking_id': 'Pengajuan peminjaman', 'user_id': 'Pengguna/peminjam', 'is_verified': 'Sudah diverifikasi lapangan',
    'approval_levels': 'Jumlah tingkat persetujuan (1/2)', 'status': 'Status', 'period': 'Rentang waktu [mulai, selesai) WIB, tstzrange',
    'units.type': 'fakultas / tata_usaha / pimpinan / prodi / lab / lainnya', 'units.parent_id': 'Unit induk',
    'users.role': 'mahasiswa / ormawa / dosen / laboran / tu / pimpinan / superadmin', 'users.blocked_until': 'Diblokir sampai (diisi trigger sanksi)',
    'users.identity_number': 'NIM/NIP', 'users.unit_id': 'Unit yang dikelola (wajib untuk laboran/TU)',
    'buildings.opens_at': 'Jam buka', 'buildings.closes_at': 'Jam tutup', 'buildings.short_name': 'Nama singkat (mis. FIK 2)',
    'floors.number': 'Nomor lantai', 'floors.plan_json': 'Denah: viewBox, outline, rooms[{code,x,y,w,h,door}], decor',
    'rooms.room_type': 'kelas / lab / seminar / kantor / perpustakaan / toilet / teknis / lainnya', 'rooms.capacity': 'Kapasitas orang',
    'rooms.is_bookable': 'Bisa dipinjam', 'rooms.floor_id': 'Lantai', 'rooms.photo_path': 'Foto ruang (disk media)',
    'room_facility.quantity': 'Jumlah fasilitas', 'room_facility.facility_id': 'Fasilitas',
    'assets.category': 'Kategori alat', 'assets.serial_number': 'Nomor seri', 'assets.status': 'tersedia / dipinjam / perawatan / rusak (diperbarui trigger)',
    'assets.estimated_value': 'Perkiraan nilai (Rp)', 'assets.room_id': 'Lokasi simpan', 'asset_stocks.quantity': 'Jumlah stok', 'asset_stocks.unit_label': 'Satuan',
    'semesters.is_active': 'Semester berjalan', 'academic_calendar_exceptions.kind': 'libur / uts / uas / lainnya',
    'academic_calendar_exceptions.blocks_courses': 'Meniadakan kuliah pada rentang ini',
    'course_schedules.day_of_week': 'Hari ISO (1 = Senin)', 'course_schedules.starts_at': 'Jam mulai', 'course_schedules.ends_at': 'Jam selesai',
    'bookings.status': 'draft / diajukan / disetujui_1 / disetujui / dipinjam / selesai / ditolak / dibatalkan / kedaluwarsa / terlambat',
    'bookings.required_levels': 'Tingkat persetujuan (dihitung trigger dari item)', 'bookings.participants': 'Jumlah peserta',
    'bookings.letter_path': 'Surat permohonan (ormawa, disk privat)', 'bookings.expires_at': 'Batas persetujuan; lewat → kedaluwarsa',
    'bookings.organization': 'Nama ormawa/himpunan', 'bookings.purpose': 'Tujuan kegiatan',
    'booking_items.item_type': 'ruang / aset / stok', 'booking_items.quantity': 'Jumlah (stok); 1 untuk ruang/aset',
    'approvals.level': 'Tingkat 1/2', 'approvals.approver_role': 'pengelola / pimpinan', 'approvals.decision': 'menunggu / disetujui / ditolak / dibatalkan',
    'approvals.approver_id': 'Pemberi keputusan', 'approvals.note': 'Catatan/alasan',
    'handovers.late_minutes': 'Menit terlambat (dihitung trigger)', 'handovers.is_damaged': 'Ada kerusakan',
    'handovers.condition_out': 'Checklist kondisi saat diserahkan', 'handovers.condition_in': 'Checklist kondisi saat kembali',
    'waitlists.status': 'menunggu / dinaikkan / batal / kedaluwarsa', 'penalty_points.reason': 'terlambat / rusak / tidak_hadir / lainnya',
    'penalty_points.points': 'Poin', 'maintenances.cost': 'Biaya (Rp)', 'maintenances.status': 'terjadwal / berjalan / selesai / dibatalkan',
    'occupancies.resource_key': "'room:<id>' atau 'asset:<id>' — kunci exclusion constraint",
    'occupancies.source_type': 'kuliah / peminjaman / perawatan', 'occupancies.state': 'kuliah / menunggu / disetujui / dipinjam / selesai / perawatan',
    'occupancies.label': 'Keterangan (mata kuliah / tujuan / pekerjaan)',
    'audit_logs.changes': 'Kolom yang berubah (jsonb)', 'audit_logs.actor_id': 'Pelaku (app.user_id)',
    'rule_settings.key': 'Nama aturan', 'rule_settings.value': 'Nilai',
}


def query(sql: str) -> list[list[str]]:
    out = subprocess.run(['psql', '-d', DB, '-At', '-F', '\t', '-c', sql], check=True, capture_output=True, text=True).stdout
    return [line.split('\t') for line in out.splitlines() if line]


in_list = ','.join(f"'{t}'" for t in TABLES)
cols = query(f"""
    SELECT table_name, column_name, format_type(a.atttypid, a.atttypmod), is_nullable, COALESCE(column_default, '')
    FROM information_schema.columns c
    JOIN pg_attribute a ON a.attrelid = (quote_ident(c.table_name))::regclass AND a.attname = c.column_name
    WHERE c.table_schema = 'public' AND c.table_name IN ({in_list})
    ORDER BY c.table_name, c.ordinal_position""")
keys = query(f"""
    SELECT tc.table_name, kcu.column_name, tc.constraint_type
    FROM information_schema.table_constraints tc
    JOIN information_schema.key_column_usage kcu ON kcu.constraint_name = tc.constraint_name AND kcu.table_name = tc.table_name
    WHERE tc.table_schema = 'public' AND tc.table_name IN ({in_list})""")
constraints = query(f"""
    SELECT conrelid::regclass::text, conname, contype, pg_get_constraintdef(oid)
    FROM pg_constraint WHERE connamespace = 'public'::regnamespace AND conrelid::regclass::text IN ({in_list})
    ORDER BY 1, contype, 2""")
indexes = query(f"""
    SELECT tablename, indexname, indexdef FROM pg_indexes
    WHERE schemaname = 'public' AND tablename IN ({in_list}) AND indexname NOT LIKE '%_pkey' ORDER BY 1, 2""")
functions = query("""
    SELECT p.proname, pg_get_function_identity_arguments(p.oid), pg_get_function_result(p.oid),
           CASE WHEN p.prosecdef THEN 'SECURITY DEFINER' ELSE '' END
    FROM pg_proc p WHERE p.pronamespace = 'public'::regnamespace AND p.proname LIKE 'fn\\_%' ORDER BY 1""")
triggers = query("""
    SELECT event_object_table, trigger_name, action_timing, string_agg(event_manipulation, ' / ' ORDER BY event_manipulation)
    FROM information_schema.triggers WHERE trigger_schema = 'public' GROUP BY 1, 2, 3 ORDER BY 1, 2""")
policies = query("SELECT tablename, policyname, cmd FROM pg_policies WHERE schemaname = 'public' ORDER BY 1, 2")
mviews = query("SELECT matviewname FROM pg_matviews WHERE schemaname = 'public' ORDER BY 1")

keymap: dict[tuple[str, str], set[str]] = {}
for t, c, k in keys:
    keymap.setdefault((t, c), set()).add({'PRIMARY KEY': 'PK', 'FOREIGN KEY': 'FK', 'UNIQUE': 'UK'}.get(k, k))

esc = lambda s: s.replace('|', '\\|')
out = [
    '# Kamus Data — SIPinjam FIK',
    '',
    '> Dihasilkan otomatis dari skema database oleh `scripts/erd/build-kamus-data.py`. Jangan diedit manual; jalankan ulang setelah migrasi berubah.',
    '',
    'Diagram relasi: [`erd.md`](erd.md) (Mermaid) · gambar [`erd.png`](erd.png) / [`erd.svg`](erd.svg).',
    '',
    '**Keterangan:** PK = primary key, FK = foreign key, UK = unique. Kolom `timestamp` (tanpa zona) disimpan UTC; `timestamptz`/`tstzrange` bebas zona dan ditampilkan WIB.',
    '',
    '## Daftar tabel',
    '',
    '| No | Tabel | Fungsi |',
    '|---|---|---|',
]
for i, (t, d) in enumerate(TABLES.items(), 1):
    out.append(f'| {i} | [`{t}`](#{t.replace("_", "-")}) | {d} |')
out += ['', 'Tabel framework (tidak di ERD): `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, '
        '`password_reset_tokens`, `migrations`, `imports`, `exports`, `failed_import_rows`, `notifications`.', '']
out += ['Materialized view: ' + ', '.join(f'`{m[0]}`' for m in mviews) + '.', '']

for t, d in TABLES.items():
    out += [f'## {t}', '', d, '', '| Kolom | Tipe | NULL | Default | Key | Keterangan |', '|---|---|---|---|---|---|']
    for table, col, typ, null, default in cols:
        if table != t:
            continue
        key = ','.join(sorted(keymap.get((t, col), set()), key=['PK', 'FK', 'UK'].index))
        default = '' if default.startswith('nextval') else default
        note = COLUMNS.get(f'{t}.{col}', COLUMNS.get(col, ''))
        out.append(f'| `{col}` | {esc(typ)} | {"Ya" if null == "YES" else "Tidak"} | {esc(default)} | {key} | {esc(note)} |')
    cons = [c for c in constraints if c[0] == t and c[2] in ('c', 'f', 'u', 'x')]
    idx = [i for i in indexes if i[0] == t]
    if cons or idx:
        out += ['', '| Constraint / index | Jenis | Definisi |', '|---|---|---|']
        kinds = {'c': 'CHECK', 'f': 'FOREIGN KEY', 'u': 'UNIQUE', 'x': 'EXCLUDE'}
        for _, name, kind, definition in cons:
            out.append(f'| `{name}` | {kinds[kind]} | `{esc(" ".join(definition.split()))}` |')
        for _, name, definition in idx:
            if any(c[1] == name for c in cons):
                continue
            out.append(f'| `{name}` | INDEX | `{esc(definition.split(" USING ", 1)[-1])}` |')
    out.append('')

out += ['## Function', '', '| Nama | Parameter | Hasil | Catatan |', '|---|---|---|---|']
out += [f'| `{n}` | {esc(a) or "-"} | {esc(r)} | {s} |' for n, a, r, s in functions]
out += ['', '## Trigger', '', '| Tabel | Trigger | Waktu | Event |', '|---|---|---|---|']
out += [f'| `{t}` | `{n}` | {w} | {e} |' for t, n, w, e in triggers]
out += ['', '## Kebijakan RLS', '', '| Tabel | Policy | Perintah |', '|---|---|---|']
out += [f'| `{t}` | `{n}` | {c} |' for t, n, c in policies]
OUT.write_text('\n'.join(out) + '\n', encoding='utf-8')
print(f'wrote {OUT}')
