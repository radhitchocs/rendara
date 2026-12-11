@props([
    'action',
    'title',
    'confirmLabel' => 'Ya, lanjutkan',
    'cancelLabel' => 'Tidak',
    'triggerLabel',
    'triggerClass' => 'rd-btn-outline',
    'danger' => false,
])
{{--
    Tombol + dialog konfirmasi sebelum mengirim POST (pengganti confirm() bawaan browser).
    Memakai <dialog> native: fokus terkunci di dalam dialog, Esc menutup, latar diredupkan.
--}}
<form method="POST" action="{{ $action }}" x-data {{ $attributes }}>
    @csrf
    <button type="button" class="{{ $triggerClass }}" x-on:click="$refs.dialog.showModal()">{{ $triggerLabel }}</button>

    <dialog x-ref="dialog" aria-labelledby="{{ $id = 'confirm-'.\Illuminate\Support\Str::random(6) }}"
            class="m-auto w-[calc(100%-2rem)] max-w-md rounded-lg border-2 border-ink bg-white p-0 text-ink backdrop:bg-black/50"
            x-on:click.self="$el.close()">
        <div class="p-6">
            <h2 id="{{ $id }}" class="text-[20px] font-extrabold leading-tight">{{ $title }}</h2>
            <div class="mt-2 text-[15px] text-gray-900">{{ $slot }}</div>
        </div>
        <div class="flex flex-col-reverse gap-2 border-t border-gray-300 p-4 sm:flex-row sm:justify-end">
            <button type="button" class="rd-btn-outline" x-on:click="$refs.dialog.close()" autofocus>{{ $cancelLabel }}</button>
            <button type="submit" @class(['rd-btn-primary', 'bg-red-800 hover:bg-red-900' => $danger])>{{ $confirmLabel }}</button>
        </div>
    </dialog>
</form>
