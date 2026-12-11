@props(['status'])
{{-- Badge status pengajuan; warnanya dari App\Enums\StatusTone (sama dengan denah dan panel). --}}
@php($tone = $status->tone())
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded border-2 px-2.5 py-0.5 text-sm font-bold '.($tone->isDashed() ? 'border-dashed' : 'border-solid')]) }}
      style="background-color: var(--tone-{{ $tone->value }}-fill); border-color: var(--tone-{{ $tone->value }}-edge); color: var(--tone-{{ $tone->value }}-text)">{{ $status->label() }}</span>
