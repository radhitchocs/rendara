"""ERD SIPinjam FIK dalam format Graphviz DOT, langsung dari katalog PostgreSQL.

- erd-1/2/3: tabel lengkap (kolom, tipe, PK/FK/UK) per kelompok; tabel kelompok lain yang dirujuk
  digambar sebagai tabel rujukan (kolom id saja) dengan catatan bagian tempat tabel lengkapnya.
"""
import os
import subprocess
import sys
from html import escape
from pathlib import Path

DB = os.environ.get('ERD_DB', 'rendara')  # nama database PostgreSQL lokal
OUT = Path(sys.argv[1])
OUT.mkdir(parents=True, exist_ok=True)

GROUPS = [
    ('erd-1', 'ERD 1 · Pengelola & lokasi', '#F3F1EC', ['units', 'users', 'buildings', 'floors', 'rooms']),
    ('erd-2', 'ERD 2 · Fasilitas & aset', '#F3F1EC', ['facilities', 'room_facility', 'assets', 'asset_stocks']),
    ('erd-3', 'ERD 3 · Pengajuan & persetujuan', '#FBE9EC', ['bookings', 'booking_items', 'approvals']),
    ('erd-4', 'ERD 4 · Serah-terima, antrean & sanksi', '#FBE9EC', ['handovers', 'waitlists', 'penalty_points']),
    ('erd-5', 'ERD 5 · Jadwal kuliah & perawatan', '#E8EEF9', ['semesters', 'academic_calendar_exceptions', 'course_schedules', 'maintenances']),
    ('erd-6', 'ERD 6 · Pengunci jadwal & pendukung', '#E8EEF9', ['occupancies', 'audit_logs', 'rule_settings']),
]
HOME = {t: label.split(' · ')[0] for _, label, _, tables in GROUPS for t in tables}
ALL = [t for *_, tables in GROUPS for t in tables]


def q(sql):
    out = subprocess.run(['psql', '-d', DB, '-At', '-F', '\t', '-c', sql], check=True, capture_output=True, text=True).stdout
    return [line.split('\t') for line in out.splitlines() if line]


in_list = ','.join(f"'{t}'" for t in ALL)
cols = q(f"""
    SELECT c.table_name, c.column_name,
           CASE WHEN c.data_type = 'character varying' THEN 'varchar(' || c.character_maximum_length || ')'
                WHEN c.data_type LIKE 'timestamp%with time zone' THEN 'timestamptz'
                WHEN c.data_type LIKE 'timestamp%' THEN 'timestamp'
                WHEN c.data_type = 'USER-DEFINED' THEN c.udt_name
                WHEN c.data_type LIKE 'time without%' THEN 'time'
                ELSE c.data_type END,
           c.is_nullable
    FROM information_schema.columns c
    WHERE c.table_schema = 'public' AND c.table_name IN ({in_list})
    ORDER BY c.table_name, c.ordinal_position""")
keys = q(f"""
    SELECT tc.table_name, kcu.column_name, tc.constraint_type
    FROM information_schema.table_constraints tc
    JOIN information_schema.key_column_usage kcu ON kcu.constraint_name = tc.constraint_name AND kcu.table_name = tc.table_name
    WHERE tc.table_schema = 'public' AND tc.table_name IN ({in_list}) AND tc.constraint_type IN ('PRIMARY KEY', 'FOREIGN KEY', 'UNIQUE')""")
fks = q(f"""
    SELECT tc.table_name, kcu.column_name, ccu.table_name
    FROM information_schema.table_constraints tc
    JOIN information_schema.key_column_usage kcu ON kcu.constraint_name = tc.constraint_name
    JOIN information_schema.constraint_column_usage ccu ON ccu.constraint_name = tc.constraint_name
    WHERE tc.table_schema = 'public' AND tc.constraint_type = 'FOREIGN KEY' AND tc.table_name IN ({in_list})
    ORDER BY 1, 2""")
fks = list(dict.fromkeys(tuple(f) for f in fks))

marks = {}
for t, c, k in keys:
    marks.setdefault((t, c), set()).add({'PRIMARY KEY': 'PK', 'FOREIGN KEY': 'FK', 'UNIQUE': 'UK'}[k])
nullable = {(t, c): n == 'YES' for t, c, _, n in cols}
INK, RED, BLUE, MUTED = '#16181D', '#C8102E', '#2F67C9', '#5A5F69'
FONT = 'Helvetica'


def table_label(table, full=True, fill='#FFFFFF'):
    rows = [f'<TR><TD COLSPAN="3" BGCOLOR="{INK}" ALIGN="LEFT" PORT="title"><FONT COLOR="#FFFFFF" POINT-SIZE="17"><B>{table}</B></FONT></TD></TR>']
    for t, c, typ, _ in cols:
        if t != table or (not full and c != 'id'):
            continue
        key = ','.join(sorted(marks.get((t, c), set()), key=['PK', 'FK', 'UK'].index))
        color = RED if 'PK' in key else (BLUE if 'FK' in key else MUTED)
        name = f'<B>{escape(c)}</B>' if key else escape(c)
        key_cell = f'<TD ALIGN="LEFT"><FONT COLOR="{color}"><B>{key}</B></FONT></TD>' if key else '<TD></TD>'
        rows.append(f'<TR><TD ALIGN="LEFT" PORT="{c}">{name}</TD><TD ALIGN="LEFT"><FONT COLOR="{MUTED}">{escape(typ)}</FONT></TD>'
                    f'{key_cell}</TR>')
    if not full:
        rows.append(f'<TR><TD COLSPAN="3" ALIGN="LEFT"><FONT COLOR="{MUTED}" POINT-SIZE="14"><I>lengkap di {HOME[table]}</I></FONT></TD></TR>')
    return (f'<<TABLE BORDER="1" CELLBORDER="0" CELLSPACING="0" CELLPADDING="5" COLOR="{INK}" BGCOLOR="{fill}">'
            + ''.join(rows) + '</TABLE>>')


HEADER = (f'  graph [fontname="{FONT}", bgcolor="#FFFFFF", pad=0.3, nodesep=0.45, ranksep=0.9, splines=spline];\n'
          f'  node [fontname="{FONT}", fontsize=15, shape=plaintext, margin=0];\n'
          f'  edge [color="{INK}", penwidth=1.6, arrowsize=1.1, fontname="{FONT}"];\n')

# ---- bagian
for name, label, fill, tables in GROUPS:
    refs = sorted({p for c, _, p in fks if c in tables and p not in tables})
    lines = ['digraph ERD {', HEADER.replace('splines=spline', 'splines=true').replace('nodesep=0.45', 'nodesep=0.6').replace('ranksep=0.9', 'ranksep=0.7'), '  rankdir=TB;']
    for t in tables:
        lines.append(f'  "{t}" [label={table_label(t)}];')
    for t in refs:
        lines.append(f'  "{t}" [label={table_label(t, full=False, fill="#F3F1EC")}];')
    parents_in_group = [t for t in tables if any(p == t and c in tables and c != t for c, _, p in fks)]
    top = refs if refs else parents_in_group
    if top:
        lines.append('  { rank=min; ' + ' '.join(f'"{t}";' for t in top) + ' }')
    rest = [t for t in tables if t not in top]
    lines.append('  { rank=same; ' + ' '.join(f'"{t}";' for t in rest) + ' }')
    n = 0
    for child, column, parent in fks:
        if child in tables:
            tail = 'teeodot' if nullable.get((child, column)) else 'teetee'
            lines.append(f'  "{parent}" -> "{child}" [dir=both, arrowtail={tail}, arrowhead=crowodot, label=<<FONT POINT-SIZE="14" COLOR="{BLUE}">{column}</FONT>>];')
            n += 1
    lines.append('}')
    (OUT / f'{name}.dot').write_text('\n'.join(lines))
    print(name, tables, '+ rujukan', refs, n, 'relasi')
