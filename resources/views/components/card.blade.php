@props(['item','mix'=>null])
@php($song=$item instanceof \App\Models\Track)
@php($person=$item instanceof \App\Models\User || $item instanceof \App\Models\Artist)
@php($genre=$item instanceof \App\Models\Genre)
@php($url=$genre?'/genres/'.$item->slug:($item instanceof \App\Models\Playlist && $item->album?'/albums/'.$item->slug:$item->url()))
<article class="group min-w-0 shrink-0 snap-start" @if($song) data-song="{{ json_encode($item->card()) }}" @endif>
<div class="relative aspect-square overflow-hidden bg-panel {{ $person?'rounded-full':'rounded-[5px]' }}">
<img src="{{ $person?$item->avatar():($genre?$item->tracks->first()?->cover(true):$item->cover(true)) }}" alt="" class="size-full object-cover" loading="lazy">
@if($mix)<strong class="absolute inset-x-2 bottom-2 rounded-sm px-2 text-lg text-black" style="background:{{ ['#c9acff','#74afff','#fff','#ff681e'][$mix%4] }}">میکس {{ \App\Support\Persian::num($mix) }}</strong>@endif
@if($song)
<div class="cover-actions absolute inset-0 grid place-items-center opacity-0 transition group-hover:bg-black/25 group-hover:opacity-100 group-focus-within:opacity-100" :class="current?.id==={{ $item->id }} && playing && 'opacity-100 bg-black/25'">
<button class="absolute inset-0 grid place-items-center" aria-label="پخش {{ $item->title }}" @click="playCard($el)">
<span class="grid size-14 place-items-center rounded-full bg-white text-black transition hover:scale-105 sm:size-16">
<x-icon name="play" class="size-7 fill-current" x-show="current?.id!=={{ $item->id }} || !playing"/>
<x-icon name="pause" class="size-7 fill-current" x-show="current?.id==={{ $item->id }} && playing"/>
</span></button>
<div class="absolute bottom-2 start-3 flex gap-3 drop-shadow-md">
@if($item->visibility==='public')<button @click="react('like',song($el))" aria-label="پسندیدن" :aria-pressed="liked.includes({{ $item->id }})"><x-icon name="heart" class="size-4.5 fill-current"/></button>@endif
<button @click="options(song($el))" aria-label="گزینه‌های آهنگ"><x-icon name="ellipsis"/></button>
</div></div>
@else
<a href="{{ $url }}" aria-label="{{ $item->name??$item->title }}" class="absolute inset-0 hover:bg-black/20"></a>
@endif
</div>
<a href="{{ $url }}" class="mt-2 block truncate text-sm font-bold">{{ $item->name??$item->title }} @if($person && $item->is_verified_artist)<x-icon name="badge-check" class="inline size-4 fill-blue-500"/>@endif</a>
@if($person)<x-follow :artist="$item"/>@elseif(!$genre)<a href="{{ $item->performer()->url() }}" class="block truncate text-sm font-medium text-muted">{{ $item->performer()->name }} {{ $item->visibility==='private'?'· خصوصی':'' }}</a>@endif
</article>
