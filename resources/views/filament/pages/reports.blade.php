<x-filament-panels::page>
    @vite('resources/css/admin/reports.css')

    <div
        class="rdr"
        x-load
        x-load-src="{{ $scriptUrl }}"
        x-data="rdReport(@js($config))"
    >
        <x-filament::tabs label="Jenis laporan" class="rdr-tabs">
            @foreach ($config['reports'] as $report)
                <x-filament::tabs.item
                    :alpine-active="'active === ' . \Illuminate\Support\Js::from($report['key'])"
                    x-on:click="select({{ \Illuminate\Support\Js::from($report['key']) }})"
                >
                    {{ $report['title'] }}
                </x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>

        <div class="rdr-layout">
            {{-- Filter & ringkasan --}}
            <x-filament::section class="rdr-panel">
                <x-slot name="heading">
                    <span x-text="current?.title">{{ $config['reports'][0]['title'] }}</span>
                </x-slot>
                <x-slot name="description">
                    <span x-text="current?.description">{{ $config['reports'][0]['description'] }}</span>
                </x-slot>

                <div class="rdr-fields">
                    <label class="rdr-field">
                        <span class="rdr-label">Dari tanggal</span>
                        <x-filament::input.wrapper>
                            <x-filament::input type="date" x-model="filters.start" />
                        </x-filament::input.wrapper>
                    </label>
                    <label class="rdr-field">
                        <span class="rdr-label">Sampai tanggal</span>
                        <x-filament::input.wrapper>
                            <x-filament::input type="date" x-model="filters.end" />
                        </x-filament::input.wrapper>
                    </label>
                </div>

                <div class="rdr-ranges" role="group" aria-label="Periode cepat">
                    <button type="button" class="rdr-chip" x-on:click="setRange('month')">Bulan ini</button>
                    <button type="button" class="rdr-chip" x-on:click="setRange('lastMonth')">Bulan lalu</button>
                    <button type="button" class="rdr-chip" x-on:click="setRange('days30')">30 hari</button>
                    <button type="button" class="rdr-chip" x-on:click="setRange('year')">Tahun ini</button>
                </div>

                <label class="rdr-field">
                    <span class="rdr-label">Unit pengelola</span>
                    @if ($config['isUnitLocked'])
                        <span class="rdr-static">{{ $config['unitName'] }}</span>
                    @else
                        <x-filament::input.wrapper>
                            <x-filament::input.select x-model="filters.unit_id">
                                <option value="">Semua unit</option>
                                @foreach ($config['units'] as $unit)
                                    <option value="{{ $unit['id'] }}">{{ $unit['name'] }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    @endif
                </label>

                <div class="rdr-actions">
                    <x-filament::button color="danger" icon="heroicon-m-document-text" x-on:click="setView('pdf')" x-bind:disabled="status === 'loading'">
                        Lihat PDF
                    </x-filament::button>
                    <x-filament::button color="success" icon="heroicon-m-table-cells" x-on:click="setView('excel')" x-bind:disabled="status === 'loading'">
                        Lihat Excel
                    </x-filament::button>
                    <x-filament::button color="gray" size="sm" icon="heroicon-m-arrow-path" tooltip="Menghitung ulang ringkasan laporan dari data terbaru" x-on:click="refreshData()" x-bind:disabled="status === 'loading'">
                        Perbarui data
                    </x-filament::button>
                </div>

                <dl class="rdr-summary" x-show="status === 'ready'" x-cloak>
                    <template x-for="item in result?.summary ?? []" :key="item.label">
                        <div class="rdr-summary-item">
                            <dt x-text="item.label"></dt>
                            <dd x-text="format(item.value, item.type)"></dd>
                        </div>
                    </template>
                </dl>
            </x-filament::section>

            {{-- Pratinjau --}}
            <section class="rdr-preview" aria-live="polite">
                <header class="rdr-toolbar">
                    <div class="rdr-segment" role="tablist" aria-label="Format pratinjau">
                        <button type="button" role="tab" x-on:click="setView('pdf')" x-bind:aria-selected="view === 'pdf'">PDF</button>
                        <button type="button" role="tab" x-on:click="setView('excel')" x-bind:aria-selected="view === 'excel'">Excel</button>
                    </div>
                    <span class="rdr-count" x-show="status === 'ready'" x-cloak x-text="`${result?.rows.length ?? 0} baris · ${result?.meta.period ?? ''}`"></span>
                    <x-filament::button
                        size="sm"
                        color="gray"
                        icon="heroicon-m-arrow-down-tray"
                        x-on:click="download()"
                        x-bind:disabled="status !== 'ready'"
                    >
                        <span x-text="view === 'pdf' ? 'Unduh PDF' : 'Unduh Excel'">Unduh</span>
                    </x-filament::button>
                </header>

                <div class="rdr-stage">
                    {{-- Memuat --}}
                    <div class="rdr-skeleton" x-show="status === 'loading' || status === 'idle' || (view === 'pdf' && status === 'ready' && pdfStatus === 'loading')">
                        <div class="rdr-skeleton-bar" style="width: 45%"></div>
                        <div class="rdr-skeleton-bar" style="width: 70%"></div>
                        <div class="rdr-skeleton-grid">
                            @for ($i = 0; $i < 18; $i++)
                                <span></span>
                            @endfor
                        </div>
                        <p>Menyiapkan laporan…</p>
                    </div>

                    {{-- Gagal --}}
                    <div class="rdr-empty" x-show="status === 'error'" x-cloak>
                        <x-filament::icon icon="heroicon-o-exclamation-triangle" class="rdr-empty-icon" />
                        <h3>Laporan belum bisa ditampilkan</h3>
                        <p x-text="errorMessage"></p>
                        <x-filament::button size="sm" color="gray" x-on:click="load()">Coba lagi</x-filament::button>
                    </div>

                    {{-- PDF --}}
                    <template x-if="status === 'ready' && view === 'pdf' && pdfStatus === 'ready'">
                        <div class="rdr-pdf">
                            <template x-if="!isMobile">
                                <iframe :src="pdfUrl" title="Pratinjau PDF laporan"></iframe>
                            </template>
                            <template x-if="isMobile">
                                <div class="rdr-empty">
                                    <x-filament::icon icon="heroicon-o-document-text" class="rdr-empty-icon" />
                                    <h3 x-text="`Laporan ${result.title} siap`"></h3>
                                    <p>Pratinjau PDF dibuka di tab baru agar nyaman dibaca di layar kecil.</p>
                                    <x-filament::button size="sm" x-on:click="openPdf()">Buka PDF</x-filament::button>
                                </div>
                            </template>
                        </div>
                    </template>
                    <div class="rdr-empty" x-show="status === 'ready' && view === 'pdf' && pdfStatus === 'error'" x-cloak>
                        <x-filament::icon icon="heroicon-o-exclamation-triangle" class="rdr-empty-icon" />
                        <h3>PDF gagal dibuat</h3>
                        <p>Coba muat ulang halaman, atau gunakan pratinjau Excel.</p>
                    </div>

                    {{-- Excel --}}
                    <template x-if="status === 'ready' && view === 'excel'">
                        <div class="rdr-sheet-wrap">
                            <table class="rdr-sheet" :style="sheetStyle">
                                <colgroup>
                                    <col style="width: 2.75rem">
                                    <template x-for="(width, index) in sheetWidths" :key="index">
                                        <col :style="`width: ${width}ch`">
                                    </template>
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="rdr-corner"></th>
                                        <template x-for="letter in sheetColumns" :key="letter">
                                            <th x-text="letter"></th>
                                        </template>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(line, rowIndex) in previewSheet" :key="rowIndex">
                                        <tr :class="`is-${line.kind}`">
                                            <th x-text="rowIndex + 1"></th>
                                            <template x-for="cell in cellsOf(line)" :key="cell.key">
                                                <td :colspan="cell.span" :class="cell.numeric && 'is-num'" :title="cell.text" x-text="cell.text"></td>
                                            </template>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <p class="rdr-sheet-note" x-show="!hasRows">Tidak ada data pada periode ini.</p>
                            <p class="rdr-sheet-note" x-show="previewTruncated" x-text="`Pratinjau menampilkan 500 baris pertama dari ${result.rows.length}. File Excel berisi semua baris.`"></p>
                        </div>
                    </template>
                </div>
            </section>
        </div>
    </div>
</x-filament-panels::page>
