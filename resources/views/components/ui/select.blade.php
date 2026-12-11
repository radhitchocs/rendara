{{--
    Dropdown / dropdown pencarian SIPinjam FIK (logika: resources/js/ui/select.js).

    Props:
      name              nama hidden input untuk form biasa (opsional)
      items             array PHP [['value','label','description'?,'group'?,'meta'?,'badge'?=>['text','class']], ...]
      itemsExpr         ekspresi JS sumber item (dipakai di dalam komponen Alpine lain), menggantikan `items`
      value             nilai awal
      model             nama properti Alpine induk untuk x-model (opsional)
      searchable        tampilkan kotak pencarian
      clearable         tombol hapus pilihan
      placeholder, searchPlaceholder, emptyText, title (judul bottom sheet di mobile)
      id                id tombol pemicu (untuk <label for>)
      error             tampilkan state error

    Contoh: <x-ui.select name="unit" :items="$opsi" searchable clearable placeholder="Semua unit" />
--}}
@props([
    'name' => null,
    'items' => [],
    'itemsExpr' => null,
    'value' => null,
    'model' => null,
    'searchable' => false,
    'clearable' => false,
    'placeholder' => 'Pilih…',
    'searchPlaceholder' => 'Cari…',
    'emptyText' => 'Tidak ada hasil',
    'title' => null,
    'id' => null,
    'error' => false,
])
@php
    $id ??= 'rds-'.\Illuminate\Support\Str::random(6);
    $config = [
        'value' => $value,
        'searchable' => (bool) $searchable,
        'clearable' => (bool) $clearable,
        'placeholder' => $placeholder,
        'searchPlaceholder' => $searchPlaceholder,
        'emptyText' => $emptyText,
        'title' => $title,
    ];
    $itemsJs = $itemsExpr ? "() => ({$itemsExpr})" : \Illuminate\Support\Js::from(array_values($items))->toHtml();
@endphp
<div x-data="rdSelect(Object.assign({{ \Illuminate\Support\Js::from($config) }}, { items: {{ $itemsJs }} }))"
     @if ($model) x-modelable="value" x-model="{{ $model }}" @endif
     @keydown="onKeydown($event)"
     @click.outside="!sheet && close(false)"
     {{ $attributes->merge(['class' => 'relative']) }}>
    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="value" value="{{ $value }}">
    @endif

    <button type="button"
            id="{{ $id }}"
            x-ref="trigger"
            @click="toggle()"
            role="combobox"
            aria-haspopup="listbox"
            :aria-expanded="open"
            aria-controls="{{ $id }}-list"
            @class([
                'rd-input flex min-h-[46px] items-center gap-2 text-left cursor-pointer',
                'border-red-500' => $error,
            ])
            :class="open && 'border-gray-900 ring-[3px] ring-ring/50'">
        <span class="flex min-w-0 flex-1 items-center gap-2">
            <template x-if="selected && selected.badge">
                <span class="inline-flex h-5 shrink-0 items-center rounded-md px-1.5 text-[11px] font-medium text-black" :class="selected.badge.class" x-text="selected.badge.text"></span>
            </template>
            <span class="truncate" :class="selected ? 'text-gray-900' : 'text-gray-500'" x-text="selected ? selected.label : placeholder">{{ $placeholder }}</span>
            <template x-if="selected && selected.meta">
                <span class="ml-auto shrink-0 pl-2 text-xs text-gray-500" x-text="selected.meta"></span>
            </template>
        </span>
        <span class="w-5 shrink-0" x-show="clearable && value !== ''" aria-hidden="true"></span>
        <x-lucide name="chevron-down" class="size-4 shrink-0 text-gray-500 transition-transform duration-200" ::class="open && 'rotate-180'" />
    </button>

    @if ($clearable)
        <button type="button"
                x-show="value !== ''"
                x-cloak
                @click.stop="clear()"
                class="absolute right-9 top-1/2 -translate-y-1/2 rounded-full p-1 text-gray-500 hover:bg-gray-100 hover:text-gray-900 transition-colors"
                aria-label="Hapus pilihan">
            <x-lucide name="x" class="size-3.5" />
        </button>
    @endif

    {{-- Latar bottom sheet (mobile) --}}
    <div x-show="open && sheet" x-cloak x-transition.opacity.duration.200ms
         class="fixed inset-0 z-[110] bg-black/30" @click="close()"></div>

    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="z-[120] flex flex-col overflow-hidden border border-gray-200 bg-white shadow-lg"
         :class="sheet
            ? 'fixed inset-x-0 bottom-0 max-h-[75svh] rounded-t-3xl pb-[env(safe-area-inset-bottom)]'
            : ['absolute left-0 right-0 min-w-[16rem] max-h-80 rounded-2xl', dropUp ? 'bottom-full mb-2 origin-bottom' : 'top-full mt-2 origin-top'].join(' ')">

        <template x-if="sheet">
            <div class="flex items-center justify-between px-5 pt-3 pb-2">
                <span class="block h-1.5 w-12 rounded-full bg-gray-300 absolute left-1/2 top-2 -translate-x-1/2"></span>
                <span class="mt-3 text-base font-semibold" x-text="title || placeholder"></span>
                <button type="button" @click="close()" class="mt-3 rounded-full p-2 hover:bg-gray-100" aria-label="Tutup">
                    <x-lucide name="x" class="size-4" />
                </button>
            </div>
        </template>

        <div x-show="searchable" class="border-b border-gray-100 p-2">
            <label class="flex items-center gap-2 rounded-xl bg-gray-50 px-3 py-2">
                <x-lucide name="search" class="size-4 shrink-0 text-gray-500" />
                <input x-ref="search"
                       type="text"
                       x-model="query"
                       @change.stop
                       :placeholder="searchPlaceholder"
                       class="w-full bg-transparent text-sm outline-none placeholder:text-gray-500"
                       role="searchbox"
                       aria-autocomplete="list"
                       aria-controls="{{ $id }}-list"
                       :aria-activedescendant="activeId"
                       autocomplete="off">
                <button type="button" x-show="query" @click="query = ''; $refs.search.focus()" class="rounded-full p-0.5 hover:bg-gray-200" aria-label="Hapus pencarian">
                    <x-lucide name="x" class="size-3.5" />
                </button>
            </label>
        </div>

        <ul x-ref="list"
            id="{{ $id }}-list"
            role="listbox"
            tabindex="-1"
            :aria-activedescendant="activeId"
            class="flex-1 overflow-y-auto overscroll-contain p-1.5 outline-none rd-scroll">
            <template x-for="row in rows" :key="row.key">
                <li :role="row.type === 'option' ? 'option' : 'presentation'"
                    :id="row.type === 'option' ? `${uid}-opt-${row.index}` : null"
                    :data-index="row.type === 'option' ? row.index : null"
                    :aria-selected="row.type === 'option' ? String(row.item.value === value) : null"
                    :aria-disabled="row.type === 'option' && row.item.disabled ? 'true' : null"
                    @click="row.type === 'option' && choose(row.item)"
                    @mousemove="row.type === 'option' && !row.item.disabled && (active = row.index)"
                    :class="row.type === 'group'
                        ? 'sticky top-0 z-10 bg-white/95 px-3 pt-3 pb-1 text-xs font-semibold text-gray-500 backdrop-blur'
                        : ['flex cursor-pointer items-center gap-3 rounded-xl px-3 transition-colors', sheet ? 'py-3' : 'py-2.5',
                           row.index === active ? 'bg-gray-100' : '',
                           row.item.disabled ? 'cursor-not-allowed opacity-50' : ''].join(' ')">
                    <template x-if="row.type === 'group'">
                        <span x-text="row.label"></span>
                    </template>
                    <template x-if="row.type === 'option'">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <template x-if="row.item.badge">
                                <span class="inline-flex h-5 shrink-0 items-center rounded-md px-1.5 text-[11px] font-medium text-black" :class="row.item.badge.class" x-text="row.item.badge.text"></span>
                            </template>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm text-gray-900" :class="row.item.value === value && 'font-semibold'" x-html="highlight(row.item.label)"></p>
                                <template x-if="row.item.description">
                                    <p class="truncate text-xs text-gray-500" x-html="highlight(row.item.description)"></p>
                                </template>
                            </div>
                            <template x-if="row.item.meta">
                                <span class="shrink-0 text-xs font-medium text-gray-700" x-text="row.item.meta"></span>
                            </template>
                            <span class="w-4 shrink-0">
                                <template x-if="row.item.value === value">
                                    <x-lucide name="check" class="size-4" />
                                </template>
                            </span>
                        </div>
                    </template>
                </li>
            </template>

            <li x-show="filtered.length === 0" class="flex flex-col items-center gap-2 px-3 py-8 text-center text-sm text-gray-500" role="presentation">
                <x-lucide name="search-x" class="size-6 text-gray-400" />
                <span x-text="emptyText"></span>
            </li>
        </ul>
    </div>
</div>
