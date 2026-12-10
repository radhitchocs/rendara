#!/usr/bin/env python3
"""Bangun ERD SIPinjam FIK (Mermaid) langsung dari skema database hasil migrasi.

    python3 scripts/erd/build-erd.py [nama_database]     # default: rendara
    node scripts/erd/render.mjs                         # docs/erd.mmd → docs/erd.svg + docs/erd.png (butuh Chrome)

Tabel framework Laravel/Filament (sessions, cache, jobs, imports, notifications, ...) tidak digambar.
Relasi dengan FK yang boleh NULL ditulis |o--o{ (nol atau satu induk).
"""

import subprocess
import sys
from pathlib import Path

DB = sys.argv[1] if len(sys.argv) > 1 else 'rendara'
OUT = Path(__file__).resolve().parents[2] / 'docs' / 'erd.mmd'
SKIP = {'migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens',
        'imports', 'exports', 'failed_import_rows', 'notifications'}
ORDER = ['units', 'users', 'buildings', 'floors', 'rooms', 'facilities', 'room_facility', 'assets', 'asset_stocks',
         'semesters', 'academic_calendar_exceptions', 'course_schedules', 'bookings', 'booking_items', 'approvals',
         'handovers', 'waitlists', 'penalty_points', 'maintenances', 'occupancies', 'audit_logs', 'rule_settings']


def query(sql: str) -> list[list[str]]:
    out = subprocess.run(['psql', '-d', DB, '-At', '-F', '\t', '-c', sql], check=True, capture_output=True, text=True).stdout
    return [line.split('\t') for line in out.splitlines() if line]


columns = query("""
    SELECT c.table_name, c.column_name,
           CASE WHEN c.data_type = 'character varying' THEN 'varchar'
                WHEN c.data_type LIKE 'timestamp%with time zone' THEN 'timestamptz'
                WHEN c.data_type LIKE 'timestamp%' THEN 'timestamp'
                WHEN c.data_type = 'USER-DEFINED' THEN c.udt_name
                WHEN c.data_type = 'time without time zone' THEN 'time'
                ELSE replace(c.data_type, ' ', '_') END,
           c.is_nullable
    FROM information_schema.columns c
    JOIN information_schema.tables t ON t.table_name = c.table_name AND t.table_schema = c.table_schema
    WHERE c.table_schema = 'public' AND t.table_type = 'BASE TABLE'
    ORDER BY c.table_name, c.ordinal_position""")
keys = query("""
    SELECT tc.table_name, kcu.column_name, tc.constraint_type
    FROM information_schema.table_constraints tc
    JOIN information_schema.key_column_usage kcu ON kcu.constraint_name = tc.constraint_name AND kcu.table_name = tc.table_name
    WHERE tc.table_schema = 'public' AND tc.constraint_type IN ('PRIMARY KEY', 'FOREIGN KEY', 'UNIQUE')""")
fks = query("""
    SELECT tc.table_name, kcu.column_name, ccu.table_name
    FROM information_schema.table_constraints tc
    JOIN information_schema.key_column_usage kcu ON kcu.constraint_name = tc.constraint_name
    JOIN information_schema.constraint_column_usage ccu ON ccu.constraint_name = tc.constraint_name
    WHERE tc.table_schema = 'public' AND tc.constraint_type = 'FOREIGN KEY'""")

marks: dict[tuple[str, str], list[str]] = {}
for table, column, kind in keys:
    marks.setdefault((table, column), []).append({'PRIMARY KEY': 'PK', 'FOREIGN KEY': 'FK', 'UNIQUE': 'UK'}[kind])

nullable = {(t, c): n == 'YES' for t, c, _, n in columns}
tables: dict[str, list[str]] = {}
for table, column, dtype, _ in columns:
    if table in SKIP:
        continue
    key = ','.join(sorted(set(marks.get((table, column), [])), key=['PK', 'FK', 'UK'].index))
    tables.setdefault(table, []).append(f'        {dtype} {column}{" " + key if key else ""}')

lines = ['erDiagram']
for table in [t for t in ORDER if t in tables] + sorted(set(tables) - set(ORDER)):
    lines.append(f'    {table.upper()} {{')
    lines.extend(tables[table])
    lines.append('    }')

seen = set()
for child, column, parent in sorted(fks):
    if child in SKIP or parent in SKIP or (child, column) in seen:
        continue
    seen.add((child, column))
    left = '|o' if nullable.get((child, column)) else '||'
    lines.append(f'    {parent.upper()} {left}--o{{ {child.upper()} : "{column}"')

OUT.write_text('\n'.join(lines) + '\n', encoding='utf-8')
print(f'wrote {OUT} ({len(tables)} tabel, {len(seen)} relasi)')
