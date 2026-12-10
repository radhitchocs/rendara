@props(['config', 'mode' => 'public'])

@php
    use Illuminate\Support\Js;

    /** Pecah nama ruang menjadi beberapa baris agar muat di kotak ruang (perkiraan lebar huruf). */
    $wrap = function (string $text, float $width, float $fontSize): array {
        $maxChars = max(4, (int) floor(($width - 12) / ($fontSize * 0.56)));
        $lines = [];
        $line = '';
        foreach (explode(' ', $text) as $word) {
            $candidate = trim($line.' '.$word);
            if (mb_strlen($candidate) > $maxChars && $line !== '') {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }
        $lines[] = $line;

        return array_slice($lines, 0, 3);
    };

    $doorLine = function (array $room): array {
        $x = $room['x']; $y = $room['y']; $w = $room['w']; $h = $room['h'];
        $len = min(34, ($room['door'] === 'E' || $room['door'] === 'W' ? $h : $w) * 0.35);

        return match ($room['door'] ?? 'S') {
            'N' => [$x + $w / 2 - $len / 2, $y, $x + $w / 2 + $len / 2, $y],
            'E' => [$x + $w, $y + $h / 2 - $len / 2, $x + $w, $y + $h / 2 + $len / 2],
            'W' => [$x, $y + $h / 2 - $len / 2, $x, $y + $h / 2 + $len / 2],
            default => [$x + $w / 2 - $len / 2, $y + $h, $x + $w / 2 + $len / 2, $y + $h],
        };
    };

    $rooms = $config['rooms'];
    $initialFloor = $config['floors'][0]['number'] ?? 1;
@endphp

<div {{ $attributes->merge(['class' => 'dn']) }} data-mode="{{ $mode }}" x-data="denah({{ Js::from($config) }})">
    {{-- Pola isi untuk penanda status selain warna --}}
    <svg width="0" height="0" class="dn-defs" aria-hidden="true" focusable="false">
        <defs>
            <pattern id="dn-pat-kuliah" width="10" height="10" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                <line x1="0" y1="0" x2="0" y2="10" class="dn-pat-line" />
            </pattern>
            <pattern id="dn-pat-menunggu" width="12" height="12" patternUnits="userSpaceOnUse">
                <circle cx="6" cy="6" r="1.8" class="dn-pat-dot" />
            </pattern>
            <pattern id="dn-pat-perawatan" width="14" height="14" patternUnits="userSpaceOnUse">
                <path d="M0 0L14 14M14 0L0 14" class="dn-pat-line" />
            </pattern>
            <pattern id="dn-pat-dipinjam" width="8" height="8" patternUnits="userSpaceOnUse" patternTransform="rotate(-45)">
                <line x1="0" y1="0" x2="0" y2="8" class="dn-pat-line" />
            </pattern>
        </defs>
    </svg>

    {{-- Bilah kendali --}}
    <div class="dn-toolbar">
        <div class="dn-lift" role="radiogroup" aria-label="Pilih lantai">
            <span class="dn-lift-label">Lantai</span>
            @foreach (array_reverse($config['floors']) as $floor)
                <button type="button" role="radio" class="dn-lift-btn"
                        x-on:click="selectFloor({{ $floor['number'] }})"
                        x-bind:aria-checked="activeFloor === {{ $floor['number'] }}"
                        x-bind:class="{ 'is-active': activeFloor === {{ $floor['number'] }} }"
                        aria-label="{{ $floor['name'] }}">
                    <span>{{ $floor['number'] }}</span>
                    <small x-show="matches" x-cloak x-text="matchCount({{ $floor['number'] }})"></small>
                </button>
            @endforeach
        </div>

        <div class="dn-time">
            <label class="dn-field">
                <span>Tanggal</span>
                <input type="date" x-model="date" x-on:change="refresh()" class="dn-input">
            </label>
            <div class="dn-slider">
                <div class="dn-slider-head">
                    <span>Jam</span>
                    <output x-text="timeLabel" class="dn-time-out"></output>
                </div>
                <input type="range" min="420" max="1230" step="30" x-model.number="minutes" x-on:input="refreshSoon()"
                       aria-label="Jam yang ditampilkan" x-bind:aria-valuetext="timeLabel" class="dn-range">
                <div class="dn-slider-scale" aria-hidden="true"><span>07.00</span><span>14.00</span><span>21.00</span></div>
            </div>
            <button type="button" class="dn-btn dn-btn-ghost" x-on:click="setNow()">
                <span class="dn-live" x-bind:class="{ 'is-on': live }"></span> Sekarang
            </button>
        </div>
    </div>

    {{-- Filter --}}
    <details class="dn-filters" x-bind:open="filtersOpen" x-on:toggle="filtersOpen = $el.open">
        <summary>
            <span>Cari ruang</span>
            <span class="dn-filter-count" x-show="matches" x-cloak x-text="`${matches?.size ?? 0} ruang cocok`"></span>
        </summary>
        <div class="dn-filter-grid">
            <label class="dn-field">
                <span>Kapasitas minimal</span>
                <input type="number" min="1" inputmode="numeric" placeholder="mis. 40" x-model.number="filters.capacity" class="dn-input">
            </label>
            <label class="dn-field">
                <span>Jenis ruang</span>
                <select x-model="filters.type" class="dn-input">
                    <option value="">Semua jenis</option>
                    <option value="kelas">Ruang kelas</option>
                    <option value="lab">Laboratorium</option>
                    <option value="seminar">Ruang seminar</option>
                </select>
            </label>
            <label class="dn-field">
                <span>Kosong dari</span>
                <select x-model="filters.from" class="dn-input">
                    <option value="">—</option>
                    <template x-for="slot in slots" :key="slot"><option :value="slot" x-text="slot"></option></template>
                </select>
            </label>
            <label class="dn-field">
                <span>sampai</span>
                <select x-model="filters.to" class="dn-input">
                    <option value="">—</option>
                    <template x-for="slot in slots" :key="slot"><option :value="slot" x-text="slot"></option></template>
                </select>
            </label>
            <fieldset class="dn-facility-filter">
                <legend>Fasilitas</legend>
                @foreach ($config['facilities'] as $facility)
                    <label class="dn-chip">
                        <input type="checkbox" value="{{ $facility['code'] }}" x-model="filters.facilities">
                        <span>{{ $facility['name'] }}</span>
                    </label>
                @endforeach
            </fieldset>
            <div class="dn-filter-actions">
                <button type="button" class="dn-btn dn-btn-primary" x-on:click="applyFilters()">Terapkan</button>
                <button type="button" class="dn-btn dn-btn-ghost" x-on:click="clearFilters()">Reset</button>
                <p class="dn-filter-error" x-show="filterError" x-cloak x-text="filterError" role="alert"></p>
            </div>
        </div>
    </details>

    <div class="dn-body">
        {{-- Kanvas denah --}}
        <div class="dn-canvas" x-ref="canvas" x-on:pointerleave="hover(null)">
            <div class="dn-canvas-head">
                <strong x-text="floorName"></strong>
                <span class="dn-canvas-meta">
                    <span x-show="!isOpen" x-cloak class="dn-closed">Di luar jam operasional (07.00–21.00)</span>
                    <span x-show="loading" x-cloak class="dn-loading">Memuat…</span>
                </span>
                <span class="dn-zoom" role="group" aria-label="Perbesar denah">
                    <button type="button" class="dn-icon-btn" x-on:click="zoomBy(1.25)" aria-label="Perbesar">+</button>
                    <button type="button" class="dn-icon-btn" x-on:click="zoomBy(0.8)" aria-label="Perkecil">−</button>
                    <button type="button" class="dn-icon-btn" x-on:click="resetView()" aria-label="Kembalikan ukuran">⤢</button>
                </span>
            </div>

            @foreach ($config['floors'] as $floor)
                @php $plan = $floor['plan'] ?? []; @endphp
                <svg viewBox="{{ $plan['viewBox'] ?? '0 0 1000 440' }}" class="dn-svg" role="group"
                     aria-label="Denah {{ $floor['name'] }} {{ $config['building']['name'] }}"
                     x-show="activeFloor === {{ $floor['number'] }}" @if ($floor['number'] !== $initialFloor) style="display:none" @endif
                     x-on:pointerdown="panStart($event)" x-on:pointermove="panMove($event)" x-on:pointerup="panEnd($event)" x-on:pointercancel="panEnd($event)"
                     x-on:wheel.prevent="wheel($event)">
                    <g x-bind:transform="stageTransform">
                        @isset($plan['outline'])
                            <rect class="dn-outline" x="{{ $plan['outline']['x'] }}" y="{{ $plan['outline']['y'] }}" width="{{ $plan['outline']['w'] }}" height="{{ $plan['outline']['h'] }}" />
                        @endisset

                        @foreach ($plan['decor'] ?? [] as $decor)
                            @switch($decor['type'])
                                @case('corridor')
                                @case('area')
                                    <rect class="dn-{{ $decor['type'] }}" x="{{ $decor['x'] }}" y="{{ $decor['y'] }}" width="{{ $decor['w'] }}" height="{{ $decor['h'] }}" />
                                    @isset($decor['label'])
                                        <text class="dn-decor-label" x="{{ $decor['x'] + $decor['w'] / 2 }}" y="{{ $decor['y'] + $decor['h'] / 2 + 4 }}">{{ $decor['label'] }}</text>
                                    @endisset
                                    @break
                                @case('stairs')
                                    <rect class="dn-stairs" x="{{ $decor['x'] }}" y="{{ $decor['y'] }}" width="{{ $decor['w'] }}" height="{{ $decor['h'] }}" />
                                    @for ($step = $decor['y'] + 9; $step < $decor['y'] + $decor['h']; $step += 9)
                                        <line class="dn-step" x1="{{ $decor['x'] }}" y1="{{ $step }}" x2="{{ $decor['x'] + $decor['w'] }}" y2="{{ $step }}" />
                                    @endfor
                                    <text class="dn-decor-label dn-decor-small" x="{{ $decor['x'] + $decor['w'] / 2 }}" y="{{ $decor['y'] + $decor['h'] + 12 }}">Tangga</text>
                                    @break
                                @case('entrance')
                                    <rect class="dn-entrance" x="{{ $decor['x'] }}" y="{{ $decor['y'] }}" width="{{ $decor['w'] }}" height="{{ $decor['h'] }}" />
                                    <text class="dn-decor-label dn-decor-small" x="{{ $decor['x'] + $decor['w'] / 2 }}" y="{{ $decor['y'] + $decor['h'] + 12 }}">{{ $decor['label'] ?? '' }}</text>
                                    @break
                                @case('text')
                                    <text class="dn-decor-label dn-decor-small" x="{{ $decor['x'] }}" y="{{ $decor['y'] }}"
                                          @if ($decor['vertical'] ?? false) transform="rotate(-90 {{ $decor['x'] }} {{ $decor['y'] }})" @endif>{{ $decor['label'] }}</text>
                                    @break
                            @endswitch
                        @endforeach

                        @foreach ($plan['rooms'] ?? [] as $shape)
                            @php
                                $meta = $rooms[$shape['code']] ?? null;
                                $name = $shape['label'] ?? ($meta['name'] ?? $shape['code']);
                                $fontSize = $shape['w'] < 90 ? 10 : 12.5;
                                $lines = $wrap($name, $shape['w'], $fontSize);
                                $cx = $shape['x'] + $shape['w'] / 2;
                                $blockHeight = count($lines) * ($fontSize + 2) + ($meta['is_bookable'] ?? false ? 14 : 0);
                                $top = $shape['y'] + $shape['h'] / 2 - $blockHeight / 2 + $fontSize;
                                $door = $doorLine($shape);
                                $code = Js::from($shape['code']);
                            @endphp
                            <g class="dn-room" tabindex="0" role="button"
                               data-code="{{ $shape['code'] }}"
                               x-bind:class="roomClasses({{ $code }})"
                               x-bind:aria-label="ariaLabel({{ $code }})"
                               x-bind:aria-pressed="selected === {{ $code }}"
                               x-on:click="open({{ $code }})"
                               x-on:keydown.enter.prevent="open({{ $code }})"
                               x-on:keydown.space.prevent="open({{ $code }})"
                               x-on:pointerenter="hover({{ $code }}, $event)"
                               x-on:pointermove="hover({{ $code }}, $event)"
                               x-on:focus="hover({{ $code }}, $event)"
                               x-on:blur="hover(null)">
                                <rect class="dn-room-fill" x="{{ $shape['x'] }}" y="{{ $shape['y'] }}" width="{{ $shape['w'] }}" height="{{ $shape['h'] }}" />
                                <rect class="dn-room-pattern" x="{{ $shape['x'] }}" y="{{ $shape['y'] }}" width="{{ $shape['w'] }}" height="{{ $shape['h'] }}" />
                                <rect class="dn-room-edge" x="{{ $shape['x'] }}" y="{{ $shape['y'] }}" width="{{ $shape['w'] }}" height="{{ $shape['h'] }}" />
                                <line class="dn-door" x1="{{ $door[0] }}" y1="{{ $door[1] }}" x2="{{ $door[2] }}" y2="{{ $door[3] }}" />
                                <text class="dn-room-name" x="{{ $cx }}" y="{{ $top }}" font-size="{{ $fontSize }}">
                                    @foreach ($lines as $index => $line)
                                        <tspan x="{{ $cx }}" dy="{{ $index === 0 ? 0 : $fontSize + 2 }}">{{ $line }}</tspan>
                                    @endforeach
                                </text>
                                @if ($meta['is_bookable'] ?? false)
                                    <text class="dn-room-status" x="{{ $cx }}" y="{{ $top + count($lines) * ($fontSize + 2) + 3 }}" x-text="statusShort({{ $code }})"></text>
                                @endif
                                @if (($meta['is_bookable'] ?? false) && ! ($meta['is_verified'] ?? true))
                                    <circle class="dn-unverified-dot" cx="{{ $shape['x'] + $shape['w'] - 9 }}" cy="{{ $shape['y'] + 9 }}" r="3.5">
                                        <title>Data belum diverifikasi</title>
                                    </circle>
                                @endif
                            </g>
                        @endforeach

                        {{-- Kompas: sisi atas denah = selatan (mengikuti papan denah gedung) --}}
                        @isset($plan['compass'])
                            <g class="dn-compass" transform="translate({{ $plan['compass']['x'] }} {{ $plan['compass']['y'] }})" aria-hidden="true">
                                <text y="-14">S</text>
                                <line x1="0" y1="-10" x2="0" y2="10" />
                                <line x1="-10" y1="0" x2="10" y2="0" />
                                <text y="22">U</text>
                            </g>
                        @endisset
                    </g>
                </svg>
            @endforeach

            {{-- Tooltip --}}
            <div class="dn-tooltip" x-show="hovered && !isTouch" x-cloak x-bind:style="tooltipStyle" role="status">
                <strong x-text="rooms[hovered]?.name"></strong>
                <span class="dn-badge" x-bind:class="`is-${statusOf(hovered)}`" x-text="statusLabel(statusOf(hovered))"></span>
                <span x-show="statuses[hovered]?.label" x-text="detailLine(hovered)"></span>
            </div>
        </div>

        {{-- Panel detail ruang (samping di desktop, bottom sheet di HP) --}}
        <aside class="dn-panel" x-show="selected" x-cloak x-transition.opacity
               role="dialog" aria-modal="false" x-bind:aria-label="rooms[selected]?.name" x-on:keydown.escape.window="close()">
            <template x-if="selected">
                <div class="dn-panel-inner">
                    <div class="dn-panel-grip" aria-hidden="true"></div>
                    <header class="dn-panel-head">
                        <div>
                            <p class="dn-panel-kicker" x-text="`${rooms[selected].type_label} · Lantai ${rooms[selected].floor}`"></p>
                            <h3 x-text="rooms[selected].name"></h3>
                        </div>
                        <button type="button" class="dn-icon-btn" x-on:click="close()" aria-label="Tutup detail ruang">✕</button>
                    </header>

                    <div class="dn-panel-status">
                        <span class="dn-badge" x-bind:class="`is-${statusOf(selected)}`" x-text="statusLabel(statusOf(selected))"></span>
                        <span x-text="detailLine(selected)"></span>
                    </div>

                    <p class="dn-unverified" x-show="!rooms[selected].is_verified">
                        Data ruang belum diverifikasi lapangan (kapasitas/fasilitas masih perkiraan).
                    </p>

                    <dl class="dn-specs">
                        <div x-show="rooms[selected].capacity"><dt>Kapasitas</dt><dd x-text="`${rooms[selected].capacity} orang`"></dd></div>
                        <div x-show="rooms[selected].unit"><dt>Pengelola</dt><dd x-text="rooms[selected].unit"></dd></div>
                        <div x-show="rooms[selected].is_bookable"><dt>Persetujuan</dt><dd x-text="rooms[selected].approval_levels === 2 ? '2 tingkat (TU → Wakil Dekan II)' : '1 tingkat (pengelola)'"></dd></div>
                    </dl>

                    <div class="dn-tags" x-show="rooms[selected].facilities.length">
                        <template x-for="facility in rooms[selected].facilities" :key="facility.code">
                            <span class="dn-tag" x-text="facility.quantity > 1 ? `${facility.name} ×${facility.quantity}` : facility.name"></span>
                        </template>
                    </div>

                    <div x-show="rooms[selected].assets.length" class="dn-assets">
                        <h4>Alat di ruang ini</h4>
                        <ul><template x-for="asset in rooms[selected].assets" :key="asset"><li x-text="asset"></li></template></ul>
                    </div>

                    <div class="dn-timeline">
                        <h4 x-text="`Jadwal ${dateLabel}`"></h4>
                        <p x-show="timelineLoading" class="dn-muted">Memuat jadwal…</p>
                        <p x-show="!timelineLoading && !timeline.length" class="dn-muted">Belum ada pemakaian pada tanggal ini.</p>
                        <ol>
                            <template x-for="item in timeline" :key="item.starts + item.label">
                                <li x-bind:class="`is-${timelineStatus(item)}`">
                                    <time x-text="`${item.starts}–${item.ends}`"></time>
                                    <span x-text="item.label"></span>
                                    <em x-text="statusLabel(timelineStatus(item))"></em>
                                </li>
                            </template>
                        </ol>
                    </div>

                    <p x-show="rooms[selected].description" class="dn-muted" x-text="rooms[selected].description"></p>

                    <a x-show="rooms[selected].is_bookable && bookUrl" x-bind:href="bookingLink(selected)" class="dn-btn dn-btn-primary dn-book">
                        Ajukan peminjaman <span x-text="`· ${timeLabel}`"></span>
                    </a>
                </div>
            </template>
        </aside>
    </div>

    {{-- Legenda (warna + pola + teks) --}}
    <ul class="dn-legend" aria-label="Keterangan status ruang">
        @foreach (['tersedia' => 'Tersedia', 'kuliah' => 'Sedang kuliah', 'dipinjam' => 'Dipinjam', 'menunggu' => 'Menunggu persetujuan', 'perawatan' => 'Perawatan', 'tidak_bisa' => 'Tidak bisa dipinjam'] as $status => $label)
            <li><svg viewBox="0 0 20 14" aria-hidden="true" class="dn-swatch is-{{ $status }}"><rect class="dn-room-fill" width="20" height="14" rx="3" /><rect class="dn-room-pattern" width="20" height="14" rx="3" /></svg>{{ $label }}</li>
        @endforeach
        <li><svg viewBox="0 0 14 14" aria-hidden="true" class="dn-swatch"><circle class="dn-unverified-dot" cx="7" cy="7" r="4" /></svg>Belum diverifikasi</li>
    </ul>
</div>
