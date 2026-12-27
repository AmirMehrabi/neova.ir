<x-layout :title="$title">
@if(isset($artist))
<section class="mb-6 flex flex-wrap items-center gap-6 rounded-lg bg-panel bg-cover bg-center p-6 sm:p-10" @if($artist->banner_path) style="background-image:linear-gradient(#0006,#000b),url('/media/{{ $artist->banner_path }}')" @endif>
<img class="size-24 rounded-full object-cover sm:size-40" src="{{ $artist->avatar() }}" alt="">
<div class="min-w-0 flex-1 space-y-2 break-words"><h1>{{ $title }} @if($artist->is_verified_artist)<x-icon name="badge-check" class="inline fill-blue-500"/>@endif</h1>
<p><bdi dir="ltr">{{ '@'.$artist->username }}</bdi> · {{ $artist->location }}</p><p>{{ $artist->bio }}</p>
@if($artist->website)<a rel="noopener nofollow" target="_blank" class="text-blue-300" href="{{ $artist->website }}">{{ $artist->website }}</a>@endif
<p class="text-sm">{{ \App\Support\Persian::num($artist->tracks_count) }} آهنگ · {{ \App\Support\Persian::num($artist->followers_count) }} دنبال‌کننده · {{ \App\Support\Persian::num($artist->following_count) }} دنبال‌شونده</p></div>
@if(auth()->id()===$artist->id)<a href="/settings" class="btn">ویرایش نمایه</a>@else<x-follow :artist="$artist"/><button class="text-xs" @click="report('user',{{ $artist->id }})">گزارش</button>@endif
</section>
@else
<h1>{{ $title }} {{ request('q') }}</h1>
@endif
@if(isset($tabs))<nav class="tabs">@foreach($tabs as $k=>$label)<a class="{{ $tab===$k?'chosen':'' }}" href="{{ $path.$k }}">{{ $label }}</a>@endforeach</nav>@endif
@if(request()->is('library*'))
<button class="primary mb-6" @click="createList()">+ ساخت لیست پخش یا آلبوم</button>
@endif
@foreach($groups as $kind=>$items)
@if($items->count())
<section class="mb-10" data-list>
<div class="mb-5 flex items-center gap-4"><h2>{{ ['members'=>'کاربران','musicians'=>'هنرمندان دنبال‌شده'][$kind]??$tabs[$kind]??'آهنگ‌ها' }}</h2>
@if($items->first() instanceof \App\Models\Track)<button class="btn" @click="playList($el)">پخش همه</button>
@if($kind==='history')<form action="/library/history" method="post" @submit="if(!confirm('تاریخچه پاک شود؟'))$event.preventDefault()">@csrf @method('DELETE')<button>پاک کردن تاریخچه</button></form>@endif
@endif</div>
<div class="cards">
@foreach($items as $item)<div class="min-w-0"><x-card :item="$item"/>
@if($kind==='history')<form action="/library/history/{{ $item->slug }}" method="post">@csrf @method('DELETE')<button class="text-xs text-muted">حذف از تاریخچه</button></form>@endif
</div>@endforeach
</div>{{ $items->links() }}</section>@endif
@endforeach
@if(collect($groups)->every(fn($g)=>!$g->count()))<p class="notice">هنوز چیزی برای نمایش نیست. <a class="text-accent" href="/">کشف موسیقی</a></p>@endif
</x-layout>
