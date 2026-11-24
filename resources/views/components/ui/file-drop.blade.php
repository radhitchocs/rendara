{{--
    Unggah berkas dengan drag & drop, pratinjau gambar, dan validasi tipe/ukuran di sisi klien.
    Input file asli tetap dipakai form (validasi server tidak berubah).
--}}
@props(['name', 'accept' => 'image/*', 'maxMb' => 2, 'hint' => null, 'error' => null, 'required' => false])
@php $inputId = $name.'-'.\Illuminate\Support\Str::random(4); @endphp
<div x-data="{
        file: null,
        preview: null,
        dragging: false,
        problem: @js($error),
        accept: @js($accept),
        maxBytes: {{ (int) ($maxMb * 1024 * 1024) }},
        pick(files) {
            const f = files && files[0];
            if (!f) return;
            const okType = this.accept.split(',').some((t) => t.trim() === f.type || (t.trim().endsWith('/*') && f.type.startsWith(t.trim().slice(0, -1))));
            if (!okType) { this.reset(); this.problem = 'Format berkas harus JPG atau PNG.'; return; }
            if (f.size > this.maxBytes) { this.reset(); this.problem = `Ukuran berkas ${(f.size / 1048576).toFixed(1)} MB melebihi batas {{ $maxMb }} MB.`; return; }
            const dt = new DataTransfer(); dt.items.add(f); this.$refs.input.files = dt.files;
            this.problem = null; this.file = f;
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = f.type.startsWith('image/') ? URL.createObjectURL(f) : null;
        },
        reset() {
            this.$refs.input.value = '';
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.file = null; this.preview = null;
        },
        size(bytes) { return bytes < 1048576 ? `${Math.round(bytes / 1024)} KB` : `${(bytes / 1048576).toFixed(1)} MB`; },
     }"
     {{ $attributes->except('required')->merge(['class' => 'space-y-2']) }}>
    <input x-ref="input" id="{{ $inputId }}" type="file" name="{{ $name }}" accept="{{ $accept }}" class="sr-only"
           @change="pick($event.target.files)" @if ($required) required @endif>

    <label for="{{ $inputId }}"
           x-show="!file"
           @dragover.prevent="dragging = true"
           @dragleave.prevent="dragging = false"
           @drop.prevent="dragging = false; pick($event.dataTransfer.files)"
           class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-6 py-8 text-center transition-colors focus-within:border-gray-900"
           :class="dragging ? 'border-black bg-gray-50' : (problem ? 'border-red-400 bg-red-50/40' : 'border-gray-300 hover:border-gray-500 hover:bg-gray-50')">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-100">
            <x-lucide name="upload" class="size-5 text-gray-600" />
        </span>
        <span class="text-sm font-medium text-gray-900">
            <span class="hidden sm:inline">Seret foto ke sini atau </span><span class="underline underline-offset-2">pilih berkas</span>
        </span>
        @if ($hint)
            <span class="text-xs text-gray-500">{{ $hint }}</span>
        @endif
    </label>

    <div x-show="file" x-cloak class="flex items-center gap-4 rounded-2xl border border-gray-200 bg-white p-3">
        <div class="h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-gray-100">
            <template x-if="preview"><img :src="preview" alt="Pratinjau bukti transfer" class="h-full w-full object-cover"></template>
        </div>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium text-gray-900" x-text="file?.name"></p>
            <p class="text-xs text-gray-500" x-text="file ? size(file.size) : ''"></p>
        </div>
        <label for="{{ $inputId }}" class="cursor-pointer rounded-full bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-200">Ganti</label>
        <button type="button" @click="reset()" class="rounded-full p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-900" aria-label="Hapus berkas">
            <x-lucide name="x" class="size-4" />
        </button>
    </div>

    <p x-show="problem" x-cloak class="rd-error" x-text="problem" role="alert"></p>
</div>
