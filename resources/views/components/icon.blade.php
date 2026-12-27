@props(['name'])
<svg aria-hidden="true" {{ $attributes->merge(['class' => str_contains($attributes->get('class', ''), 'size-') ? 'shrink-0' : 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><use href="/icons.svg#{{ $name }}"/></svg>
