<x-layout :title="$playlist->title">
<section class="box mb-6 flex flex-wrap items-center gap-6"><img class="size-40 rounded" src="{{ $playlist->cover() }}" alt=""><div class="min-w-0 flex-1 break-words"><a href="{{ $playlist->user->url() }}">{{ $playlist->user->name }}</a><h1>{{ $playlist->title }}</h1><p>{{ $playlist->description }}</p>
@if($playlist->released_at)<span x-text="date('{{ $playlist->released_at }}')"></span>@endif
</div></section>
<div data-list class="mx-auto max-w-3xl space-y-5">
<div class="flex flex-wrap gap-2">@if(count($tracks))<button class="primary" @click="playList($el)">پخش همه</button><button class="btn" @click="playList($el,true)">پخش تصادفی</button>@endif
@if($playlist->visibility==='public')
<button class="btn" @click="saveList({{ $playlist->id }},'{{ $playlist->url() }}')" x-text="saved.includes({{ $playlist->id }})?'حذف از کتابخانه':'ذخیره در کتابخانه'"></button>
<button class="btn" @click="share({url:'{{ $playlist->url() }}'})">اشتراک‌گذاری</button>@endif</div>
@can('update',$playlist)
<details class="box"><summary>ویرایش {{ $playlist->type==='album'?'آلبوم':'لیست پخش' }}</summary><x-list-form :playlist="$playlist"/>
<form method="post" action="{{ $playlist->url() }}" onsubmit="return confirm('حذف شود؟')">@csrf @method('DELETE')<button class="mt-4 text-red-300">حذف مجموعه</button></form></details>
@endcan
@forelse($tracks as $t)
<div class="flex items-center gap-3"><x-row :track="$t"/>
@can('update',$playlist)
@foreach([-1,1] as $delta)<button @disabled($loop->parent->index+$delta<0||$loop->parent->index+$delta>=count($tracks)) @click="order($el,{{ $loop->parent->index }},{{ $delta }})" aria-label="تغییر ترتیب">{{ $delta===1?'↓':'↑' }}</button>@endforeach
<form method="post" action="{{ $playlist->url() }}/tracks/{{ $t->slug }}">@csrf @method('DELETE')<button aria-label="حذف آهنگ"><x-icon name="x"/></button></form>@endcan</div>
@empty<p class="notice">از منوی هر آهنگ، آن را به این مجموعه اضافه کن.</p>@endforelse</div></x-layout>
