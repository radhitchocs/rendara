#!/usr/bin/env python3
"""Bangun gambar ERD Rendara (docs/erd.svg) — notasi crow's foot, tanpa dependensi.

Data kolom mengikuti skema hasil migrasi (lihat docs/kamus-data.md). Bila skema berubah,
perbarui ENTITIES/RELATIONS di bawah lalu jalankan:

    python3 scripts/erd/build-erd.py
    # PNG (opsional, butuh Google Chrome):
    "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" --headless \
        --screenshot=docs/erd.png --window-size=1660,1170 --force-device-scale-factor=2 \
        --default-background-color=ffffffff "file://$PWD/docs/erd.svg"
"""

from pathlib import Path
from xml.sax.saxutils import escape

OUT = Path(__file__).resolve().parents[2] / "docs" / "erd.svg"

W, H = 1660, 1170
BOX_W = 290
HEAD_H = 30
ROW_H = 20
FONT = "Montserrat, 'Helvetica Neue', Helvetica, Arial, sans-serif"

C = {
    "ink": "#171717",
    "muted": "#737373",
    "line": "#525252",
    "border": "#d4d4d4",
    "pk_bg": "#f5f5f5",
    "pk": "#b45309",
    "fk": "#1d4ed8",
    "uk": "#15803d",
}

# (nama, x, y, [(kolom, tipe, key)])
ENTITIES = {
    "users": (60, 110, [
        ("id", "bigint", "PK"), ("name", "varchar(255)", ""), ("email", "varchar(255)", "UK"),
        ("email_verified_at", "timestamp", ""), ("password", "varchar(255)", ""),
        ("role", "varchar(20)", ""), ("partner_id", "bigint", "FK"),
        ("remember_token", "varchar(100)", ""), ("created_at", "timestamp", ""),
        ("updated_at", "timestamp", ""),
    ]),
    "partners": (60, 420, [
        ("id", "bigint", "PK"), ("name", "varchar(255)", ""), ("slug", "varchar(255)", "UK"),
        ("description", "text", ""), ("address", "text", ""), ("latitude", "numeric(9,6)", ""),
        ("longitude", "numeric(9,6)", ""), ("phone", "varchar(255)", ""),
        ("whatsapp", "varchar(255)", ""), ("instagram", "varchar(255)", ""),
        ("logo_path", "varchar(255)", ""), ("cover_path", "varchar(255)", ""),
        ("opening_hours", "jsonb", ""), ("bank_name", "varchar(255)", ""),
        ("bank_account_no", "varchar(255)", ""), ("bank_account_holder", "varchar(255)", ""),
        ("is_active", "boolean", ""), ("created_at", "timestamp", ""), ("updated_at", "timestamp", ""),
    ]),
    "vehicle_categories": (470, 110, [
        ("id", "bigint", "PK"), ("type", "varchar(20)", "UK"), ("name", "varchar(255)", ""),
        ("slug", "varchar(255)", "UK"), ("created_at", "timestamp", ""), ("updated_at", "timestamp", ""),
    ]),
    "vehicles": (470, 340, [
        ("id", "bigint", "PK"), ("partner_id", "bigint", "FK"), ("category_id", "bigint", "FK"),
        ("plate_number", "varchar(255)", "UK"), ("brand", "varchar(255)", ""),
        ("model", "varchar(255)", ""), ("year", "smallint", ""), ("transmission", "varchar(20)", ""),
        ("seats", "smallint", ""), ("fuel_type", "varchar(255)", ""),
        ("daily_rate", "numeric(12,2)", ""), ("status", "varchar(20)", ""),
        ("photo_path", "varchar(255)", ""), ("description", "text", ""),
        ("created_at", "timestamp", ""), ("updated_at", "timestamp", ""),
    ]),
    "drivers": (470, 770, [
        ("id", "bigint", "PK"), ("partner_id", "bigint", "FK"), ("name", "varchar(255)", ""),
        ("phone", "varchar(255)", ""), ("daily_fee", "numeric(12,2)", ""),
        ("is_active", "boolean", ""), ("created_at", "timestamp", ""), ("updated_at", "timestamp", ""),
    ]),
    "customers": (880, 110, [
        ("id", "bigint", "PK"), ("name", "varchar(255)", ""), ("phone", "varchar(255)", ""),
        ("email", "varchar(255)", ""), ("nik", "char(16)", "UK"),
        ("driver_license_no", "varchar(255)", ""), ("address", "text", ""),
        ("created_at", "timestamp", ""), ("updated_at", "timestamp", ""),
    ]),
    "rentals": (880, 400, [
        ("id", "bigint", "PK"), ("booking_code", "varchar(255)", "UK"),
        ("customer_id", "bigint", "FK"), ("vehicle_id", "bigint", "FK"), ("driver_id", "bigint", "FK"),
        ("start_date", "date", ""), ("end_date", "date", ""), ("returned_at", "timestamptz", ""),
        ("status", "varchar(255)", ""), ("daily_rate_snapshot", "numeric(12,2)", ""),
        ("driver_fee_snapshot", "numeric(12,2)", ""), ("total_amount", "numeric(12,2)", ""),
        ("odometer_start", "integer", ""), ("odometer_end", "integer", ""), ("notes", "text", ""),
        ("expires_at", "timestamptz", ""), ("created_at", "timestamp", ""), ("updated_at", "timestamp", ""),
    ]),
    "maintenances": (880, 880, [
        ("id", "bigint", "PK"), ("vehicle_id", "bigint", "FK"), ("description", "text", ""),
        ("cost", "numeric(12,2)", ""), ("started_at", "date", ""), ("finished_at", "date", ""),
        ("created_at", "timestamp", ""), ("updated_at", "timestamp", ""),
    ]),
    "payments": (1290, 400, [
        ("id", "bigint", "PK"), ("rental_id", "bigint", "FK"), ("type", "varchar(255)", ""),
        ("amount", "numeric(12,2)", ""), ("method", "varchar(255)", ""),
        ("sender_name", "varchar(255)", ""), ("proof_path", "varchar(255)", ""),
        ("status", "varchar(255)", ""), ("verified_by", "bigint", "FK"),
        ("verified_at", "timestamptz", ""), ("rejection_note", "text", ""),
        ("created_at", "timestamp", ""), ("updated_at", "timestamp", ""),
    ]),
    "penalties": (1290, 770, [
        ("id", "bigint", "PK"), ("rental_id", "bigint", "FK"), ("type", "varchar(255)", ""),
        ("amount", "numeric(12,2)", ""), ("notes", "text", ""),
        ("created_at", "timestamp", ""), ("updated_at", "timestamp", ""),
    ]),
}

# (induk, anak, kolom FK, FK boleh NULL?, rute, posisi garis)
# Rute "right": induk kanan → anak kiri lewat garis vertikal di x = posisi.
# Rute "down"/"up": induk di atas/bawah anak dalam satu kolom, garis vertikal di x = posisi.
# Rute "over-top": memutar lewat atas diagram pada y = posisi, masuk dari kanan anak.
RELATIONS = [
    ("partners", "users", "partner_id", True, "up", 205),
    ("partners", "vehicles", "partner_id", False, "right", 420),
    ("partners", "drivers", "partner_id", False, "right", 395),
    ("vehicle_categories", "vehicles", "category_id", False, "down", 615),
    ("vehicles", "maintenances", "vehicle_id", False, "right", 790),
    ("drivers", "rentals", "driver_id", True, "right", 805),
    ("vehicles", "rentals", "vehicle_id", False, "right", 825),
    ("customers", "rentals", "customer_id", False, "down", 1025),
    ("rentals", "payments", "rental_id", False, "right", 1230),
    ("rentals", "penalties", "rental_id", False, "right", 1210),
    ("users", "payments", "verified_by", True, "over-top", 88),
]


def row_y(entity: str, column: str) -> float:
    x, y, cols = ENTITIES[entity]
    index = [c[0] for c in cols].index(column)
    return y + HEAD_H + index * ROW_H + ROW_H / 2


def box_h(entity: str) -> int:
    return HEAD_H + len(ENTITIES[entity][2]) * ROW_H


def entity_svg(name: str) -> str:
    x, y, cols = ENTITIES[name]
    h = box_h(name)
    out = [f'<g class="entity" id="e-{name}">']
    out.append(f'<rect x="{x}" y="{y}" width="{BOX_W}" height="{h}" rx="8" fill="#fff" stroke="{C["border"]}"/>')
    out.append(f'<path d="M{x} {y + HEAD_H}V{y + 8}a8 8 0 0 1 8-8H{x + BOX_W - 8}a8 8 0 0 1 8 8V{y + HEAD_H}Z" fill="{C["ink"]}"/>')
    out.append(f'<text x="{x + 12}" y="{y + 20}" fill="#fff" font-weight="700" font-size="13">{escape(name.upper())}</text>')
    for i, (col, typ, key) in enumerate(cols):
        ry = y + HEAD_H + i * ROW_H
        if key == "PK":
            out.append(f'<rect x="{x + 0.5}" y="{ry}" width="{BOX_W - 1}" height="{ROW_H}" fill="{C["pk_bg"]}"/>')
        if i:
            out.append(f'<line x1="{x}" y1="{ry}" x2="{x + BOX_W}" y2="{ry}" stroke="#f0f0f0"/>')
        if key:
            color = {"PK": C["pk"], "FK": C["fk"], "UK": C["uk"]}[key]
            out.append(f'<text x="{x + 10}" y="{ry + 14}" fill="{color}" font-size="10" font-weight="700">{key}</text>')
        weight = ' font-weight="700"' if key == "PK" else ""
        out.append(f'<text x="{x + 38}" y="{ry + 14}" fill="{C["ink"]}" font-size="12"{weight}>{escape(col)}</text>')
        out.append(f'<text x="{x + BOX_W - 10}" y="{ry + 14}" fill="{C["muted"]}" font-size="11" text-anchor="end">{escape(typ)}</text>')
    out.append("</g>")
    return "\n".join(out)


def one_marker(x: float, y: float, angle: int, optional: bool) -> str:
    """Penanda sisi induk: || (tepat satu) atau o| (nol atau satu). angle = arah garis keluar dari kotak."""
    parts = ['<line x1="8" y1="-7" x2="8" y2="7"/>']
    if optional:
        parts.append('<circle cx="19" cy="0" r="5" fill="#fff"/>')
    else:
        parts.append('<line x1="14" y1="-7" x2="14" y2="7"/>')
    return f'<g transform="translate({x} {y}) rotate({angle})">{"".join(parts)}</g>'


def many_marker(x: float, y: float, angle: int) -> str:
    """Penanda sisi anak: o{ (nol atau banyak). angle = arah garis keluar dari kotak."""
    return (
        f'<g transform="translate({x} {y}) rotate({angle})">'
        '<line x1="14" y1="0" x2="0" y2="-8"/><line x1="14" y1="0" x2="0" y2="8"/>'
        '<line x1="14" y1="0" x2="0" y2="0"/><circle cx="22" cy="0" r="5" fill="#fff"/></g>'
    )


def relation_svg(parent: str, child: str, fk: str, optional: bool, route: str, at: float) -> str:
    px, py_top, _ = ENTITIES[parent]
    cx, cy_top, _ = ENTITIES[child]
    py = row_y(parent, "id")
    cy = row_y(child, fk)

    if route == "right":
        pts = [(px + BOX_W, py), (at, py), (at, cy), (cx, cy)]
        markers = one_marker(px + BOX_W, py, 0, optional) + many_marker(cx, cy, 180)
    elif route == "down":
        p_bottom = py_top + box_h(parent)
        pts = [(at, p_bottom), (at, cy_top)]
        markers = one_marker(at, p_bottom, 90, optional) + many_marker(at, cy_top, 270)
    elif route == "up":
        c_bottom = cy_top + box_h(child)
        pts = [(at, py_top), (at, c_bottom)]
        markers = one_marker(at, py_top, 270, optional) + many_marker(at, c_bottom, 90)
    elif route == "over-top":
        right = cx + BOX_W + 40
        pts = [(px + BOX_W, py), (px + BOX_W + 40, py), (px + BOX_W + 40, at), (right, at), (right, cy), (cx + BOX_W, cy)]
        markers = one_marker(px + BOX_W, py, 0, optional) + many_marker(cx + BOX_W, cy, 0)
    else:
        raise ValueError(route)

    d = "M" + " L".join(f"{x} {y}" for x, y in pts)
    return f'<g class="rel"><path d="{d}" fill="none"/>{markers}</g>'


def legend_svg() -> str:
    x, y = 60, H - 72
    out = [f'<g font-size="11" fill="{C["ink"]}">']
    out.append(f'<text x="{x}" y="{y}" font-weight="700" font-size="12">Keterangan</text>')
    items = [("PK", C["pk"], "Primary key"), ("FK", C["fk"], "Foreign key (ON DELETE RESTRICT)"), ("UK", C["uk"], "Unique")]
    cx = x
    for key, color, label in items:
        out.append(f'<text x="{cx}" y="{y + 22}" fill="{color}" font-weight="700" font-size="10">{key}</text>')
        out.append(f'<text x="{cx + 24}" y="{y + 22}">{escape(label)}</text>')
        cx += 70 + len(label) * 6
    sx = x
    sy = y + 46
    out.append(f'<g stroke="{C["line"]}" stroke-width="1.4" fill="none">')
    out.append(f'<line x1="{sx}" y1="{sy}" x2="{sx + 60}" y2="{sy}"/>{one_marker(sx, sy, 0, False)}{many_marker(sx + 60, sy, 180)}')
    ox = sx + 380
    out.append(f'<line x1="{ox}" y1="{sy}" x2="{ox + 60}" y2="{sy}"/>{one_marker(ox, sy, 0, True)}{many_marker(ox + 60, sy, 180)}')
    out.append("</g>")
    out.append(f'<text x="{sx + 72}" y="{sy + 4}">tepat satu induk — nol atau banyak anak</text>')
    out.append(f'<text x="{ox + 72}" y="{sy + 4}">nol atau satu induk (FK boleh NULL) — nol atau banyak anak</text>')
    out.append("</g>")
    return "\n".join(out)


def build() -> str:
    parts = [
        f'<svg xmlns="http://www.w3.org/2000/svg" width="{W}" height="{H}" viewBox="0 0 {W} {H}" font-family="{FONT}">',
        f'<rect width="{W}" height="{H}" fill="#fff"/>',
        f'<text x="60" y="44" font-size="20" font-weight="700" fill="{C["ink"]}">ERD Rendara — Sistem Rental Kendaraan Multi-Mitra</text>',
        f'<text x="60" y="66" font-size="12" fill="{C["muted"]}">PostgreSQL · 10 tabel inti · notasi crow\'s foot</text>',
        f'<g stroke="{C["line"]}" stroke-width="1.4" stroke-linejoin="round">',
        *(relation_svg(*r) for r in RELATIONS),
        "</g>",
        *(entity_svg(name) for name in ENTITIES),
        legend_svg(),
        "</svg>",
    ]
    return "\n".join(parts) + "\n"


if __name__ == "__main__":
    OUT.write_text(build(), encoding="utf-8")
    print(f"wrote {OUT}")
