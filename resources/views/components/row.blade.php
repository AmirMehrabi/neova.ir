@props(['track'])
<div data-song="{{ json_encode($track->card()) }}" class="mb-4 flex w-full items-center gap-3 text-start">
<button class="relative shrink-0" @click="playCard($el)" aria-label="پخش {{ $track->title }}"><img class="size-12 rounded-sm object-cover" src="{{ $track->cover(true) }}" alt=""><x-icon name="play" class="absolute inset-0 m-auto size-5 fill-white opacity-0 hover:opacity-100"/></button>
<div class="min-w-0 flex-1"><a href="{{ $track->performer()->url() }}" class="block truncate text-sm text-muted">{{ $track->performer()->name }}</a>
<a href="{{ $track->url() }}" class="block truncate text-sm font-bold text-white">{{ $track->title }}</a>
<div class="mt-1 flex items-center gap-2 text-xs text-muted">
@foreach(['play'=>'plays_count','heart'=>'likes_count','repeat-2'=>'reposts_count','message-square'=>'comments_count'] as $icon=>$field)
<span class="flex items-center gap-1"><x-icon :name="$icon" class="size-3 {{ $loop->index<2?'fill-current':'' }}"/>{{ \App\Support\Persian::num($track->$field) }}</span>
@endforeach</div></div>
<button @click="options(song($el))" aria-label="گزینه‌ها"><x-icon name="ellipsis"/></button>
</div>
