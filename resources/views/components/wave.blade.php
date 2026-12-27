@props(['track','markers'=>[]])
<section class="relative mb-6 overflow-hidden rounded-lg bg-gradient-to-bl from-[#393444] to-[#201c1a] p-5 sm:p-8" data-song="{{ json_encode($track->card()) }}" x-data="wave" data-markers="{{ json_encode($markers) }}">
<img src="{{ $track->cover() }}" class="absolute inset-0 size-full object-cover opacity-25 blur-3xl" alt="">
<div class="relative flex flex-col-reverse gap-6 sm:flex-row">
<div class="flex min-w-0 flex-1 flex-col justify-between gap-6">
<div class="flex items-center gap-4">
<button class="grid size-14 shrink-0 place-items-center rounded-full bg-accent" @click="playCard($el)" aria-label="پخش {{ $track->title }}"><x-icon name="play" class="size-6 fill-white" x-show="!playing||current?.id!=={{ $track->id }}"/><x-icon name="pause" class="fill-white" x-show="playing&&current?.id==={{ $track->id }}"/></button>
<div class="min-w-0"><a class="text-sm" href="{{ $track->performer()->url() }}">{{ $track->performer()->name }}</a>
<h2 class="truncate"><a href="{{ $track->url() }}">{{ $track->title }}</a></h2>
<a class="text-xs text-gray-300" href="/genres/{{ $track->genre->slug }}">#{{ $track->genre->name }}</a></div>
</div>
<div dir="ltr">
<canvas class="h-28 w-full cursor-crosshair touch-none" x-ref="canvas" @pointerdown="pick($event)" @pointermove="hover($event)" @pointerleave="preview=null;draw()" role="slider" aria-label="شکل موج" tabindex="0" aria-valuemin="0" :aria-valuemax="track.duration" :aria-valuenow="position()" @keydown.right.stop.prevent="seek(position()+5)" @keydown.left.stop.prevent="seek(position()-5)"></canvas>
<div class="flex justify-between text-xs"><span x-text="time(preview??position())"></span><span x-text="time(track.duration)"></span></div>
</div></div>
<img class="mx-auto aspect-square w-44 rounded object-cover sm:mx-0 sm:w-1/4" src="{{ $track->cover() }}" alt="">
</div></section>
