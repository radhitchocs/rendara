@props(['config', 'mode' => 'public'])

{{--
    Denah interaktif "papan informasi gedung digital" (situs publik & panel Filament).
    SVG dirender server dari floors.plan_json; resources/js/denah/denah.js mengatur lantai, waktu,
    status, daftar ruang, strip waktu + kepadatan, detail, filter, zoom/geser.
--}}
@php
    use Illuminate\Support\Js;

    /** Pecah nama ruang menjadi baris yang muat di kotak ruang (perkiraan lebar huruf). */
    $wrap = function (string $text, float $width, float $fontSize): array {
        $maxChars = max(3, (int) floor(($width - 16) / ($fontSize * 0.6)));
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

    /** Bukaan pintu + daun dan busur ayun, seperti denah evakuasi. */
    $door = function (array $room): array {
        $x = $room['x'];
        $y = $room['y'];
        $w = $room['w'];
        $h = $room['h'];
        $side = $room['door'] ?? 'S';
        $d = min(28, ($side === 'E' || $side === 'W' ? $h : $w) * 0.3);

        return match ($side) {
            'N' => ['gap' => [$x + $w / 2 - $d / 2, $y, $x + $w / 2 + $d / 2, $y],
                'arc' => sprintf('M%.1f %.1f L%.1f %.1f A%.1f %.1f 0 0 0 %.1f %.1f', $x + $w / 2 - $d / 2, $y, $x + $w / 2 - $d / 2, $y + $d, $d, $d, $x + $w / 2 + $d / 2, $y)],
            'E' => ['gap' => [$x + $w, $y + $h / 2 - $d / 2, $x + $w, $y + $h / 2 + $d / 2],
                'arc' => sprintf('M%.1f %.1f L%.1f %.1f A%.1f %.1f 0 0 0 %.1f %.1f', $x + $w, $y + $h / 2 - $d / 2, $x + $w - $d, $y + $h / 2 - $d / 2, $d, $d, $x + $w, $y + $h / 2 + $d / 2)],
            'W' => ['gap' => [$x, $y + $h / 2 - $d / 2, $x, $y + $h / 2 + $d / 2],
                'arc' => sprintf('M%.1f %.1f L%.1f %.1f A%.1f %.1f 0 0 1 %.1f %.1f', $x, $y + $h / 2 - $d / 2, $x + $d, $y + $h / 2 - $d / 2, $d, $d, $x, $y + $h / 2 + $d / 2)],
            default => ['gap' => [$x + $w / 2 - $d / 2, $y + $h, $x + $w / 2 + $d / 2, $y + $h],
                'arc' => sprintf('M%.1f %.1f L%.1f %.1f A%.1f %.1f 0 0 1 %.1f %.1f', $x + $w / 2 - $d / 2, $y + $h, $x + $w / 2 - $d / 2, $y + $h - $d, $d, $d, $x + $w / 2 + $d / 2, $y + $h)],
        };
    };

    $rooms = $config['rooms'];
    $floors = $config['floors'];
    $initialFloor = $floors[0]['number'] ?? 1;
    $floorEn = [1 => 'First Floor', 2 => 'Second Floor', 3 => 'Third Floor'];
    $statuses = [
        'tersedia' => 'Kosong',
        'kuliah' => 'Sedang kuliah',
        'dipinjam' => 'Dipinjam',
        'menunggu' => 'Menunggu persetujuan',
        'perawatan' => 'Perawatan',
        'tidak_bisa' => 'Tidak bisa dipinjam',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'dn']) }} data-mode="{{ $mode }}" x-data="denah({{ Js::from($config) }})"
     x-bind:class="{ 'has-selection': selected, 'has-sheet': sheet }"
     x-on:keydown.escape.window="selected ? close() : (sheet = null)">

    <svg width="0" height="0" class="dn-defs" aria-hidden="true" focusable="false">
        <defs>
            <pattern id="dn-pat-kuliah" width="14" height="14" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                <line x1="0" y1="0" x2="0" y2="14" stroke="#ffffff" stroke-width="4" stroke-opacity="0.2" />
            </pattern>
            <pattern id="dn-pat-perawatan" width="16" height="16" patternUnits="userSpaceOnUse">
                <path d="M0 0L16 16M16 0L0 16" stroke="#ffffff" stroke-width="2" stroke-opacity="0.3" />
            </pattern>
            <filter id="dn-raise" x="-15%" y="-15%" width="130%" height="140%">
                <feDropShadow dx="0" dy="4" stdDeviation="4" flood-color="#000000" flood-opacity="0.3" />
            </filter>
        </defs>
    </svg>

    {{-- ============ Kiri: lantai, status (filter), filter ruang, daftar ruang ============ --}}
    <aside class="dn-side" x-bind:class="{ 'is-open': sheet === 'list' }" aria-label="Lantai dan daftar ruang">
        <div class="dn-sheet-head">
            <strong x-text="`Ruang ${floorName}`"></strong>
            <button type="button" class="dn-close" x-on:click="sheet = null" aria-label="Tutup daftar ruang">&times;</button>
        </div>

        <div class="dn-lift" role="radiogroup" aria-label="Pilih lantai">
            @foreach (array_reverse($floors) as $floor)
                <button type="button" role="radio" class="dn-lift-btn"
                        x-on:click="selectFloor({{ $floor['number'] }})"
                        x-bind:aria-checked="(activeFloor === {{ $floor['number'] }}).toString()">
                    <span class="dn-lift-num">{{ $floor['number'] }}</span>
                    <span class="dn-lift-text">
                        <strong>{{ $floor['name'] }}</strong>
                        <small>{{ $floorEn[$floor['number']] ?? 'Floor '.$floor['number'] }}</small>
                    </span>
                    <span class="dn-lift-free dn-tabular" x-text="freeCount({{ $floor['number'] }})"></span>
                </button>
            @endforeach
        </div>

        <div class="dn-side-scroll">
            <section class="dn-block" aria-labelledby="dn-legend-title">
                <h3 class="dn-block-title" id="dn-legend-title">Status <span>klik untuk memfilter</span></h3>
                <ul class="dn-legend">
                    @foreach ($statuses as $status => $label)
                        <li>
                            <button type="button" class="dn-legend-btn" x-on:click="toggleStatus('{{ $status }}')"
                                    x-bind:aria-pressed="statusFilter.includes('{{ $status }}').toString()"
                                    x-bind:class="{ 'is-off': statusFilter.length && !statusFilter.includes('{{ $status }}') }">
                                <span class="dn-swatch is-{{ $status }}" aria-hidden="true"></span>
                                <span class="dn-legend-label">{{ $label }}</span>
                                <span class="dn-legend-count dn-tabular" x-text="statusCount('{{ $status }}')"></span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </section>

            <details class="dn-block dn-filter">
                <summary class="dn-block-title">Filter ruang <span x-show="hasFilters" x-cloak class="dn-filter-on">aktif</span></summary>
                <div class="dn-filter-body">
                    <div class="dn-filter-row">
                        <label class="dn-field"><span>Kapasitas min.</span>
                            <input type="number" min="1" inputmode="numeric" placeholder="40" x-model.number="filters.capacity" class="dn-input">
                        </label>
                        <label class="dn-field"><span>Jenis</span>
                            <select x-model="filters.type" class="dn-input">
                                <option value="">Semua</option>
                                <option value="kelas">Kelas</option>
                                <option value="lab">Laboratorium</option>
                                <option value="seminar">Seminar</option>
                            </select>
                        </label>
                    </div>
                    <fieldset class="dn-facilities">
                        <legend>Fasilitas</legend>
                        @foreach ($config['facilities'] as $facility)
                            <label class="dn-check"><input type="checkbox" value="{{ $facility['code'] }}" x-model="filters.facilities"> {{ $facility['name'] }}</label>
                        @endforeach
                    </fieldset>
                    <button type="button" class="dn-link" x-on:click="clearFilters()" x-show="hasFilters" x-cloak>Hapus semua filter</button>
                </div>
            </details>

            <section class="dn-block" aria-labelledby="dn-list-title">
                <h3 class="dn-block-title" id="dn-list-title"><span x-text="`Ruang ${floorName}`"></span> <span class="dn-tabular" x-text="timeLabel"></span></h3>
                <ul class="dn-rooms">
                    <template x-for="room in floorRooms" :key="room.code">
                        <li>
                            <button type="button" class="dn-room-row" x-on:click="open(room.code); sheet = null"
                                    x-bind:aria-current="(selected === room.code).toString()"
                                    x-bind:class="{ 'is-dim': hasFilters && !matches(room.code), 'is-static': !room.is_bookable }">
                                <span class="dn-swatch" x-bind:class="`is-${statusOf(room.code)}`" aria-hidden="true"></span>
                                <span class="dn-room-row-text">
                                    <strong x-text="room.name"></strong>
                                    <span x-text="statusText(room.code)"></span>
                                </span>
                            </button>
                        </li>
                    </template>
                </ul>
            </section>
        </div>
    </aside>

    {{-- ============ Tengah: denah + strip waktu ============ --}}
    <section class="dn-main" aria-label="Denah {{ $config['building']['name'] }}">
        <div class="dn-floor-tabs" role="radiogroup" aria-label="Pilih lantai">
            @foreach ($floors as $floor)
                <button type="button" role="radio" x-on:click="selectFloor({{ $floor['number'] }})"
                        x-bind:aria-checked="(activeFloor === {{ $floor['number'] }}).toString()">Lt. {{ $floor['number'] }}</button>
            @endforeach
        </div>

        <div class="dn-canvas" x-ref="canvas" x-on:pointerleave="hover(null)">
            <p class="dn-canvas-title">
                <strong x-text="floorName"></strong>
                <span x-text="dateLabel"></span>
                <span class="dn-tabular" x-text="`pukul ${timeLabel}`"></span>
                <span x-show="!isOpen" x-cloak class="dn-closed">di luar jam operasional</span>
                <span class="dn-swipe-hint">Geser denah ke samping &rarr;</span>
            </p>

            <div class="dn-stage">
                @foreach ($floors as $floor)
                    @php $plan = $floor['plan'] ?? []; @endphp
                    <svg viewBox="{{ $plan['viewBox'] ?? '0 0 1000 440' }}" class="dn-svg" role="group" preserveAspectRatio="xMidYMid meet"
                         aria-label="Denah {{ $floor['name'] }} {{ $config['building']['name'] }}"
                         x-show="activeFloor === {{ $floor['number'] }}" @if ($floor['number'] !== $initialFloor) style="display:none" @endif
                         x-bind:class="{ 'is-zoomed': view.scale > 1 }"
                         x-on:pointerdown="panStart($event)" x-on:pointermove="panMove($event)" x-on:pointerup="panEnd($event)" x-on:pointercancel="panEnd($event)"
                         x-on:wheel="wheel($event)">
                        <g x-bind:transform="stageTransform">
                            @isset($plan['outline'])
                                <rect class="dn-floor" x="{{ $plan['outline']['x'] }}" y="{{ $plan['outline']['y'] }}" width="{{ $plan['outline']['w'] }}" height="{{ $plan['outline']['h'] }}" />
                            @endisset

                            @foreach ($plan['decor'] ?? [] as $decor)
                                @switch($decor['type'])
                                    @case('corridor')
                                    @case('area')
                                        <rect class="dn-{{ $decor['type'] }}" x="{{ $decor['x'] }}" y="{{ $decor['y'] }}" width="{{ $decor['w'] }}" height="{{ $decor['h'] }}" />
                                        @isset($decor['label'])
                                            <text class="dn-decor-label" x="{{ $decor['x'] + $decor['w'] / 2 }}" y="{{ $decor['y'] + $decor['h'] / 2 + 5 }}">{{ $decor['label'] }}</text>
                                        @endisset
                                        @break
                                    @case('entrance')
                                        <rect class="dn-entrance" x="{{ $decor['x'] }}" y="{{ $decor['y'] }}" width="{{ $decor['w'] }}" height="{{ $decor['h'] }}" />
                                        <text class="dn-decor-label dn-decor-small" x="{{ $decor['x'] + $decor['w'] / 2 }}" y="{{ $decor['y'] - 8 }}">{{ $decor['label'] ?? '' }}</text>
                                        @break
                                    @case('text')
                                        <text class="dn-decor-label dn-decor-dir" x="{{ $decor['x'] }}" y="{{ $decor['y'] }}"
                                              @if ($decor['vertical'] ?? false) transform="rotate(-90 {{ $decor['x'] }} {{ $decor['y'] }})" @endif>{{ $decor['label'] }}</text>
                                        @break
                                @endswitch
                            @endforeach

                            @foreach ($plan['rooms'] ?? [] as $shape)
                                @php
                                    $meta = $rooms[$shape['code']] ?? null;
                                    $name = $shape['label'] ?? ($meta['name'] ?? $shape['code']);
                                    $bookable = $meta['is_bookable'] ?? false;
                                    $fontSize = $shape['w'] >= 140 ? 19 : ($shape['w'] >= 70 ? 17 : 14);
                                    $lines = $wrap($name, $shape['w'], $fontSize);
                                    $cx = $shape['x'] + $shape['w'] / 2;
                                    $lineHeight = $fontSize + 3;
                                    $block = count($lines) * $lineHeight + ($bookable ? 20 : 0);
                                    $top = $shape['y'] + $shape['h'] / 2 - $block / 2 + $fontSize - 2;
                                    $doorShape = $door($shape);
                                    $code = Js::from($shape['code']);
                                @endphp
                                <g class="dn-room {{ $bookable ? 'is-bookable' : '' }}" tabindex="0" role="button" data-code="{{ $shape['code'] }}"
                                   x-bind:class="roomClasses({{ $code }})"
                                   x-bind:aria-label="ariaLabel({{ $code }})"
                                   x-bind:aria-pressed="(selected === {{ $code }}).toString()"
                                   x-on:click="open({{ $code }})"
                                   x-on:keydown.enter.prevent="open({{ $code }})"
                                   x-on:keydown.space.prevent="open({{ $code }})"
                                   x-on:pointerenter="hover({{ $code }}, $event)"
                                   x-on:pointermove="hover({{ $code }}, $event)"
                                   x-on:focus="hover({{ $code }}, $event)"
                                   x-on:blur="hover(null)">
                                    <rect class="dn-room-fill" x="{{ $shape['x'] }}" y="{{ $shape['y'] }}" width="{{ $shape['w'] }}" height="{{ $shape['h'] }}" />
                                    <rect class="dn-room-pattern" x="{{ $shape['x'] }}" y="{{ $shape['y'] }}" width="{{ $shape['w'] }}" height="{{ $shape['h'] }}" />
                                    <rect class="dn-room-edge" x="{{ $shape['x'] + 6 }}" y="{{ $shape['y'] + 6 }}" width="{{ max(0, $shape['w'] - 12) }}" height="{{ max(0, $shape['h'] - 12) }}" rx="2" />
                                    <rect class="dn-room-wall" x="{{ $shape['x'] }}" y="{{ $shape['y'] }}" width="{{ $shape['w'] }}" height="{{ $shape['h'] }}" />
                                    <line class="dn-door-gap" x1="{{ $doorShape['gap'][0] }}" y1="{{ $doorShape['gap'][1] }}" x2="{{ $doorShape['gap'][2] }}" y2="{{ $doorShape['gap'][3] }}" />
                                    <path class="dn-door-arc" d="{{ $doorShape['arc'] }}" />
                                    @if ($bookable && $shape['w'] >= 70)
                                        <circle class="dn-free-dot" cx="{{ $shape['x'] + 18 }}" cy="{{ $shape['y'] + 18 }}" r="6" />
                                    @endif
                                    <text class="dn-room-name" x="{{ $cx }}" y="{{ $top }}" font-size="{{ $fontSize }}">
                                        @foreach ($lines as $index => $line)
                                            <tspan x="{{ $cx }}" dy="{{ $index === 0 ? 0 : $lineHeight }}">{{ $line }}</tspan>
                                        @endforeach
                                    </text>
                                    @if ($bookable)
                                        <text class="dn-room-status" x="{{ $cx }}" y="{{ $top + (count($lines) - 1) * $lineHeight + 21 }}"
                                              font-size="{{ $shape['w'] >= 140 ? 16 : 15 }}" x-text="statusShort({{ $code }}, {{ $shape['w'] }})"></text>
                                    @endif
                                </g>
                            @endforeach

                            {{-- Tangga digambar di atas ruang agar tidak tertutup area seperti selasar. --}}
                            @foreach (collect($plan['decor'] ?? [])->where('type', 'stairs') as $decor)
                                <rect class="dn-stairs" x="{{ $decor['x'] }}" y="{{ $decor['y'] }}" width="{{ $decor['w'] }}" height="{{ $decor['h'] }}" />
                                @for ($step = $decor['y'] + 10; $step < $decor['y'] + $decor['h']; $step += 10)
                                    <line class="dn-step" x1="{{ $decor['x'] }}" y1="{{ $step }}" x2="{{ $decor['x'] + $decor['w'] }}" y2="{{ $step }}" />
                                @endfor
                                {{-- Mengikuti papan evakuasi: lantai dasar naik, lantai atas turun (bisa ditimpa "direction" di plan_json). --}}
                                @if (($decor['direction'] ?? ($floor['number'] > 1 ? 'down' : 'up')) === 'down')
                                    <path class="dn-stairs-arrow" data-direction="down" d="M{{ $decor['x'] + $decor['w'] / 2 }} {{ $decor['y'] + 8 }} V{{ $decor['y'] + $decor['h'] - 12 }} m-6 -8 l6 8 l6 -8" />
                                @else
                                    <path class="dn-stairs-arrow" data-direction="up" d="M{{ $decor['x'] + $decor['w'] / 2 }} {{ $decor['y'] + $decor['h'] - 8 }} V{{ $decor['y'] + 12 }} m-6 8 l6 -8 l6 8" />
                                @endif
                                <text class="dn-decor-label dn-decor-small" x="{{ $decor['x'] + $decor['w'] / 2 }}" y="{{ $decor['y'] + $decor['h'] + 16 }}">Tangga</text>
                            @endforeach

                            @isset($plan['outline'])
                                <rect class="dn-outer-wall" x="{{ $plan['outline']['x'] }}" y="{{ $plan['outline']['y'] }}" width="{{ $plan['outline']['w'] }}" height="{{ $plan['outline']['h'] }}" />
                            @endisset

                            @isset($plan['compass'])
                                <g class="dn-compass" transform="translate({{ $plan['compass']['x'] }} {{ $plan['compass']['y'] }})" aria-hidden="true">
                                    <text y="-14">S</text><line x1="0" y1="-9" x2="0" y2="9" /><line x1="-8" y1="0" x2="8" y2="0" /><text y="23">U</text>
                                </g>
                            @endisset
                        </g>
                    </svg>
                @endforeach

                <div class="dn-tooltip" x-show="hovered && !isTouch" x-cloak x-bind:style="tooltipStyle" role="status">
                    <strong x-text="rooms[hovered]?.name"></strong>
                    <span x-text="statusText(hovered)"></span>
                </div>
            </div>

            <button type="button" class="dn-list-toggle" x-on:click="sheet = 'list'">Daftar ruang</button>

            <div class="dn-zoom" role="group" aria-label="Perbesar denah">
                <button type="button" x-on:click="zoomBy(1.25)" aria-label="Perbesar">+</button>
                <button type="button" x-on:click="zoomBy(0.8)" aria-label="Perkecil">&minus;</button>
                <button type="button" x-on:click="resetView()" x-bind:disabled="view.scale === 1" aria-label="Ukuran awal" class="dn-zoom-reset">1:1</button>
            </div>
        </div>

        {{-- Strip waktu: kepadatan gedung per 30 menit + penanda jam yang bisa digeser --}}
        <div class="dn-strip">
            <div class="dn-strip-head">
                <div class="dn-day-nav" role="group" aria-label="Pilih tanggal">
                    <button type="button" class="dn-day-step" x-on:click="shiftDate(-1)" aria-label="Hari sebelumnya">&lsaquo;</button>
                    <label class="dn-date">
                        <span class="dn-date-label" aria-hidden="true">
                            <span class="dn-date-long" x-text="dateLabelLong"></span>
                            <span class="dn-date-short" x-text="dateLabelShort"></span>
                        </span>
                        <input type="date" x-model="date" x-on:change="dateChanged()" x-on:click="openPicker($el)" class="dn-date-input" x-bind:aria-label="`Tanggal: ${dateLabelLong}`">
                    </label>
                    <button type="button" class="dn-day-step" x-on:click="shiftDate(1)" aria-label="Hari berikutnya">&rsaquo;</button>
                </div>
                <button type="button" class="dn-now" x-on:click="setNow()" x-bind:aria-pressed="live.toString()">
                    <span class="dn-live-dot" aria-hidden="true"></span> Sekarang
                </button>
                <p class="dn-strip-legend">Kepadatan gedung per 30 menit</p>
            </div>

            <div class="dn-track" x-on:pointerdown="stripPointer($event)" x-on:pointermove="stripPointer($event)">
                <div class="dn-bars" aria-hidden="true">
                    <template x-for="(level, index) in density" :key="index">
                        <span class="dn-bar" x-bind:style="`--h:${Math.max(4, Math.round(level * 100))}%`"
                              x-bind:class="{ 'is-current': slotIndex === index, 'is-past': isToday && index < nowSlot }"></span>
                    </template>
                </div>
                <div class="dn-marker" x-bind:style="`left:${(slotIndex + 0.5) / 28 * 100}%`" aria-hidden="true">
                    <span class="dn-marker-label dn-tabular" x-text="timeLabel"></span>
                </div>
                <input type="range" class="dn-range" min="420" max="1230" step="30" x-model.number="minutes" x-on:input="refreshSoon()"
                       aria-label="Jam yang ditampilkan" x-bind:aria-valuetext="`pukul ${timeLabel}`">
            </div>
            <div class="dn-scale dn-tabular" aria-hidden="true">
                @foreach ([7, 9, 11, 13, 15, 17, 19, 21] as $hour)
                    <span style="left: {{ ($hour - 7) / 14 * 100 }}%">{{ sprintf('%02d.00', $hour) }}</span>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ Kanan: detail ruang terpilih ============ --}}
    <aside class="dn-detail" x-show="selected" x-cloak role="dialog" aria-modal="false" x-bind:aria-label="rooms[selected]?.name">
        <template x-if="selected">
            <div class="dn-detail-inner">
                <header class="dn-detail-head">
                    <div>
                        <h2 x-text="rooms[selected].name"></h2>
                        <p class="dn-en" x-text="`${typeEn(selected)} · ${rooms[selected].type_label}, Lantai ${rooms[selected].floor}`"></p>
                    </div>
                    <button type="button" class="dn-close" x-on:click="close()" aria-label="Tutup detail ruang">&times;</button>
                </header>

                <p class="dn-status-line">
                    <span class="dn-swatch" x-bind:class="`is-${statusOf(selected)}`" aria-hidden="true"></span>
                    <strong x-text="statusText(selected)"></strong>
                </p>

                <dl class="dn-specs">
                    <div x-show="rooms[selected].capacity"><dt>Kapasitas</dt><dd x-text="`${rooms[selected].capacity} orang`"></dd></div>
                    <div x-show="rooms[selected].unit"><dt>Pengelola</dt><dd x-text="rooms[selected].unit"></dd></div>
                    <div x-show="rooms[selected].is_bookable"><dt>Persetujuan</dt><dd x-text="rooms[selected].approval_levels === 2 ? 'Pengelola, lalu Wakil Dekan II' : 'Pengelola ruang'"></dd></div>
                    <div x-show="rooms[selected].facilities.length"><dt>Fasilitas</dt>
                        <dd x-text="rooms[selected].facilities.map((f) => f.quantity > 1 ? `${f.name} ×${f.quantity}` : f.name).join(', ')"></dd></div>
                    <div x-show="rooms[selected].assets.length"><dt>Alat di ruang</dt><dd x-text="rooms[selected].assets.join(', ')"></dd></div>
                </dl>

                <a x-show="rooms[selected].is_bookable && bookUrl" x-bind:href="bookingLink(selected)" class="dn-book">
                    Ajukan peminjaman <span class="dn-tabular" x-text="`mulai ${timeLabel}`"></span>
                </a>

                <section class="dn-day" x-show="rooms[selected].is_bookable">
                    <h3 x-text="`Jadwal ${dateLabel}`"></h3>
                    <p x-show="timelineLoading" class="dn-muted">Memuat jadwal…</p>
                    <div class="dn-day-grid" x-show="!timelineLoading" aria-hidden="true">
                        <template x-for="hour in hours" :key="hour">
                            <span class="dn-day-hour" x-bind:style="`top:${(hour - 7) / 14 * 100}%`">
                                <span class="dn-tabular" x-text="`${String(hour).padStart(2, '0')}.00`"></span>
                            </span>
                        </template>
                        <template x-for="item in timeline" :key="item.starts + item.label">
                            <div class="dn-day-block" x-bind:class="`is-${timelineStatus(item)}`" x-bind:style="blockStyle(item)">
                                <strong class="dn-tabular" x-text="`${item.starts.replace(':', '.')}–${item.ends.replace(':', '.')}`"></strong>
                                <span x-text="item.label"></span>
                            </div>
                        </template>
                        <span class="dn-day-now" x-bind:style="`top:${(minutes - 420) / 840 * 100}%`"></span>
                    </div>
                    <ol class="sr-only">
                        <template x-for="item in timeline" :key="item.starts + item.label">
                            <li x-text="`${item.starts}–${item.ends}: ${statusLabel(timelineStatus(item))}, ${item.label}`"></li>
                        </template>
                    </ol>
                    <p x-show="!timelineLoading && !timeline.length" class="dn-muted">Belum ada pemakaian pada tanggal ini.</p>
                </section>

                <p class="dn-note" x-show="rooms[selected].description" x-text="rooms[selected].description"></p>
                <p class="dn-note" x-show="!rooms[selected].is_verified">Catatan: kapasitas dan fasilitas ruang ini belum diverifikasi di lapangan.</p>
            </div>
        </template>
    </aside>

    <div class="dn-scrim" x-show="sheet" x-cloak x-on:click="sheet = null" aria-hidden="true"></div>
</div>
