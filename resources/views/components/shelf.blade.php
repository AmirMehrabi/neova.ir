@props(['title','items','mix'=>false])
@if(count($items))
<section x-data="carousel" class="relative min-w-0">
<h2 class="mb-3.5 text-xl font-bold sm:text-[22px]">{{ $title }}</h2>
<div class="relative">
<div x-ref="list" data-list @scroll.passive="update" @resize.window.debounce="update" @keydown.left.prevent="slide(1)" @keydown.right.prevent="slide(-1)" tabindex="0" aria-label="{{ $title }}" class="shelf flex snap-x snap-mandatory gap-4 overflow-x-auto sm:gap-8">
@foreach($items as $item)<x-card :item="$item" :mix="$mix?$loop->iteration:null"/>@endforeach
</div>
@foreach([1=>'chevron-left',-1=>'chevron-right'] as $direction=>$icon)
<button x-cloak x-show="{{ $direction===1?'more':'back' }}" class="absolute {{ $direction===1?'end-2':'start-2' }} top-[40%] z-10 grid size-8 -translate-y-1/2 place-items-center rounded-full bg-[#303030] shadow hover:bg-[#484848]" @click="slide({{ $direction }})" aria-label="{{ $direction===1?'بعدی':'قبلی' }}"><x-icon :name="$icon"/></button>
@endforeach
</div></section>
@endif
