{{-- Padanan components/ui/tooltip.tsx (radix, delay 0) sebagai tooltip CSS murni. Induk wajib `relative group/...`. --}}
@props(['side' => 'left'])
@php
    $position = match ($side) {
        'bottom' => 'top-full left-1/2 -translate-x-1/2 mt-1.5',
        'top' => 'bottom-full left-1/2 -translate-x-1/2 mb-1.5',
        'right' => 'left-full top-1/2 -translate-y-1/2 ml-1.5',
        default => 'right-full top-1/2 -translate-y-1/2 mr-1.5',
    };
    $arrow = match ($side) {
        'bottom' => 'left-1/2 -translate-x-1/2 -top-1',
        'top' => 'left-1/2 -translate-x-1/2 -bottom-1',
        'right' => 'top-1/2 -translate-y-1/2 -left-1',
        default => 'top-1/2 -translate-y-1/2 -right-1',
    };
@endphp
<span role="tooltip"
      class="max-lg:hidden pointer-events-none absolute {{ $position }} z-50 w-fit whitespace-nowrap rounded-md bg-foreground px-3 py-1.5 text-xs text-background opacity-0 scale-95 transition-[opacity,scale] duration-150 group-hover/tip:opacity-100 group-hover/tip:scale-100 group-focus-visible/tip:opacity-100 group-hover/clear:opacity-100 group-hover/clear:scale-100 group-hover/addr:opacity-100 group-hover/addr:scale-100">
    {{ $slot }}
    <span class="absolute {{ $arrow }} size-2.5 rotate-45 rounded-[2px] bg-foreground"></span>
</span>
