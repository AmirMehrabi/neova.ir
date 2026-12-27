@props(['track'])
<div data-song="{{ json_encode($track->card()) }}" class="mb-6 flex flex-wrap items-center gap-2 text-sm">
@if($track->visibility==='public')
@foreach(['like'=>'پسندیدن','repost'=>'بازنشر'] as $action=>$label)
<button class="btn" :aria-pressed="{{ $action==='like'?'liked':'reposted' }}.includes({{ $track->id }})" @click="react('{{ $action }}',song($el))"><x-icon :name="$action==='like'?'heart':'repeat-2'" class="size-4"/>{{ $label }} <span x-text="fa(counts['{{ $action.$track->id }}']??{{ $action==='like'?$track->likes_count:$track->reposts_count }})"></span></button>
@endforeach
<button class="btn" @click="share(song($el))">اشتراک‌گذاری</button>
<button class="btn" @click="share(song($el),true)">پیوند زمان‌دار</button>
@endif
<button class="btn" @click="options(song($el))">+ لیست پخش و صف</button>
@if(auth()->user()?->can('update',$track))<a class="btn" href="/studio/tracks/{{ $track->slug }}/edit">ویرایش</a>
@else<button @click="report('track',{{ $track->id }})">گزارش</button>@endif
<span class="ms-auto text-muted">{{ \App\Support\Persian::num($track->plays_count) }} پخش</span>
</div>
