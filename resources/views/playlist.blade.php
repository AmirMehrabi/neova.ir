<x-layout :title="$playlist->title">
<section class="box mb-6 flex flex-wrap items-center gap-6"><img class="size-40 rounded" src="{{ $playlist->cover() }}" alt=""><div class="min-w-0 flex-1 break-words"><a href="{{ $playlist->performer()->url() }}">{{ $playlist->performer()->name }}</a><h1>{{ $playlist->title }}</h1><p>{{ $playlist->description }}</p>
@if($playlist->album)<p>{{ \App\Models\Album::FORMATS[$playlist->album->format] }} · {{ $playlist->album->label }}</p>@endif
@if($playlist->released_at)<span x-text="date('{{ $playlist->released_at }}')"></span>@endif
</div></section>
<div data-list class="mx-auto max-w-3xl space-y-5">
<div class="flex flex-wrap gap-2">@if(count($tracks))<button class="primary" @click="playList($el)">پخش همه</button><button class="btn" @click="playList($el,true)">پخش تصادفی</button>@endif
@if($playlist->album && auth()->check())
<a class="btn" href="/metadata/album/{{ $playlist->id }}">@can('update',$playlist) ویرایش اطلاعات آلبوم @else پیشنهاد ویرایش آلبوم @endcan</a>
@endif
@if($playlist->visibility==='public')
<button class="btn" @click="saveList({{ $playlist->id }},'{{ $playlist->url() }}')" x-text="saved.includes({{ $playlist->id }})?'حذف از کتابخانه':'ذخیره در کتابخانه'"></button>
<button class="btn" @click="share({url:'{{ $playlist->url() }}'})">اشتراک‌گذاری</button>@endif</div>
@can('update',$playlist)
@if($playlist->album && $playlist->visibility==='private')
<div class="box space-y-3">
<a class="btn" href="/studio/batch?album={{ $playlist->id }}">+ بارگذاری گروهی</a>
@php($waiting=$playlist->tracks()->where(fn($q)=>$q->where('hidden',true)->orWhere('processing_status','!=','ready'))->get())
@foreach($waiting as $pending)<form method="post" action="{{ $playlist->url() }}/tracks/{{ $pending->slug }}">@csrf @method('DELETE')<button class="btn">حذف از آلبوم</button></form><p>{{ $pending->title }} · {{ $pending->processing_status==='failed'?'ناموفق':'در انتظار آماده‌سازی' }}</p>@endforeach
@if($waiting->count())<a href="/studio/tracks" class="btn">بررسی وضعیت</a>
@elseif(count($tracks))
<form action="/albums/{{ $playlist->slug }}/publish" method="post" onsubmit="return confirm('تمام آهنگ‌های خصوصی این آلبوم عمومی شوند؟')">@csrf<button class="primary">انتشار آلبوم و تمام آهنگ‌ها</button></form>
@endif
</div>
@endif
@if($available->count())
<form class="box flex flex-wrap gap-3" method="post" x-data="{slug:''}" :action="'{{ $playlist->url() }}/tracks/'+slug">@csrf @method('PUT')
<select class="min-w-0 flex-1" required x-model="slug" aria-label="آهنگ"><option value="">انتخاب آهنگ موجود</option>@foreach($available as $song)<option value="{{ $song->slug }}">{{ $song->title }}</option>@endforeach</select>
<button class="btn">افزودن به آلبوم</button></form>
@endif
<details class="box"><summary>ویرایش {{ $playlist->type==='album'?'آلبوم':'لیست پخش' }}</summary><x-list-form :playlist="$playlist"/>
<form method="post" action="{{ $playlist->url() }}" onsubmit="return confirm('حذف شود؟')">@csrf @method('DELETE')<button class="mt-4 text-red-300">حذف مجموعه</button></form></details>
@endcan
@forelse($tracks as $t)
<div class="flex items-center gap-3">@if($playlist->album)<small class="shrink-0 text-muted">{{ \App\Support\Persian::num($t->pivot->disc) }} · {{ \App\Support\Persian::num($loop->iteration) }}</small>@endif<x-row :track="$t"/>
@can('update',$playlist)
@foreach([-1,1] as $delta)<button @disabled($loop->parent->index+$delta<0||$loop->parent->index+$delta>=count($tracks)) @click="order($el,{{ $loop->parent->index }},{{ $delta }})" aria-label="تغییر ترتیب">{{ $delta===1?'↓':'↑' }}</button>@endforeach
<form method="post" action="{{ $playlist->url() }}/tracks/{{ $t->slug }}">@csrf @method('DELETE')<button aria-label="حذف آهنگ"><x-icon name="x"/></button></form>@endcan</div>
@if($playlist->album && auth()->check())
<a class="mb-3 inline-flex min-h-11 items-center text-sm text-orange-300" href="/metadata/track/{{ $t->id }}">@can('update',$t) ویرایش اطلاعات @else پیشنهاد ویرایش @endcan <span class="sr-only">{{ $t->title }}</span></a>
@endif
@empty<p class="notice">از منوی هر آهنگ، آن را به این مجموعه اضافه کن.</p>@endforelse</div></x-layout>
