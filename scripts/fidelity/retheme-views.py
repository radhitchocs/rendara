"""
Konversi kelas warna lama Rendara (slate/amber/rose/emerald/sky/indigo/teal) ke
kosakata token wia-umkm (gray/black/red/green) pada view turunan.
Sekali jalan; hasil ditinjau manual. Pemakaian: python3 scripts/fidelity/retheme-views.py <file>...
"""
import re
import sys

RULES = [
    # input & select lama → komponen .rd-input
    (r'w-full px-(?:3\.5|3|4) py-(?:2\.5|2|3|1\.5) rounded-(?:xl|lg|md) border (@error\([^)]*\) border-rose-500 @else border-slate-300 @enderror|border-slate-300|border-slate-200) text-(?:sm|xs) focus:ring-2 focus:ring-amber-500 focus:border-amber-500( bg-white)?( text-slate-800)?( font-medium)?',
     lambda m: 'rd-input' + ((' ' + m.group(1).replace('border-rose-500', 'border-red-500').replace('border-slate-300', 'border-input')) if m.group(1).startswith('@error') else '')),
    (r'block text-xs font-(?:bold|semibold) text-slate-(?:600|700) uppercase tracking-wider mb-(?:1\.5|2)', 'rd-label'),
    # tombol primer amber → hitam kapsul
    (r'bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950', 'bg-black text-white hover:bg-gray-700'),
    (r'bg-amber-(?:400|500) hover:bg-amber-(?:400|500|600) text-slate-950', 'bg-black text-white hover:bg-gray-700'),
    (r'bg-amber-500 text-slate-950', 'bg-black text-white'),
    (r'bg-amber-400 text-slate-950', 'bg-black text-white'),
    (r'shadow-(?:md|lg|xl) shadow-amber-500/(?:20|25)', 'shadow-lg'),
    (r'shadow-amber-500/(?:20|25)', ''),
    (r'focus:ring-amber-500', 'focus:ring-ring/50'),
    (r'focus:border-amber-500', 'focus:border-gray-900'),
    (r'(text|border|bg|ring|from|to|via|fill|stroke|divide)-amber-(50|100)', r'\1-gray-\2'),
    (r'(border|ring|divide)-amber-(200|300|400|500)(/\d+)?', r'\1-gray-200'),
    (r'bg-amber-(200|300)', 'bg-gray-200'),
    (r'text-amber-(400|500|600|700|800|900)', 'text-gray-900'),
    (r'hover:text-amber-(\d+)', 'hover:text-gray-900'),
    (r'bg-amber-(400|500|600)(/\d+)?', 'bg-black'),
    (r'bg-amber-950', 'bg-gray-900'),
    # status merah/hijau
    (r'rose-', 'red-'),
    (r'emerald-', 'green-'),
    (r'sky-', 'blue-'),
    (r'teal-', 'blue-'),
    # netral
    (r'slate-950', 'black'),
    (r'slate-', 'gray-'),
    (r'font-black', 'font-bold'),
    (r'font-extrabold', 'font-bold'),
    (r'rounded-2xl font-bold text-base', 'rounded-full font-medium text-base'),
    (r'  +', ' '),
]

for path in sys.argv[1:]:
    src = open(path).read()
    out = src
    for pattern, repl in RULES:
        if pattern == r'  +':
            continue
        out = re.sub(pattern, repl, out)
    open(path, 'w').write(out)
    print(path, 'updated' if out != src else 'unchanged')
