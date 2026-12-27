<x-layout :title="$artist->name">
<section class="box flex flex-wrap items-center gap-6 bg-cover bg-center sm:p-12" @if($artist->banner_path) style="background-image:linear-gradient(#0006,#000c),url('/media/{{ $artist->banner_path }}')" @endif>
<img src="{{ $artist->avatar() }}" alt="" class="size-32 rounded-full object-cover shadow-xl">
<div class="min-w-0 flex-1 space-y-3 break-words">
<h1>{{ $artist->name }} @if($artist->is_verified_artist)<x-icon name="badge-check" class="inline fill-blue-500"/>@endif</h1>
<p>{{ $artist->english }} · {{ $artist->style }} {{ $artist->location }}</p>
<p>{{ $artist->bio }}</p>
@if($artist->website)<a class="text-orange-300" href="{{ $artist->website }}" rel="nofollow noopener" target="_blank">وب‌سایت هنرمند</a>@endif
<p>{{ \App\Support\Persian::num($artist->followers()->count()) }} دنبال‌کننده</p>
<x-follow :artist="$artist"/>
@auth
@if($artist->manages(auth()->user()))<a class="btn" href="/studio/catalog?edit={{ $artist->id }}">مدیریت هنرمند</a>
@else
<form method="post" action="{{ $artist->url() }}/claim">@csrf<button class="text-xs text-muted">{{ $artist->claims()->whereKey(auth()->id())->exists()?'در انتظار بررسی مالکیت':'درخواست مالکیت این صفحه' }}</button></form>
@endif
@endauth
</div></section>
<nav class="tabs">@foreach(['all'=>'همه','tracks'=>'آهنگ‌ها و همکاری‌ها','albums'=>'آلبوم‌ها'] as $key=>$name)<a class="{{ $tab===$key?'chosen':'' }}" href="{{ $artist->url() }}/{{ $key }}">{{ $name }}</a>@endforeach</nav>
@if($tab!=='tracks')<x-shelf title="آلبوم‌ها" :items="$albums->getCollection()"/>{{ $albums->links() }}@endif
@if($tab!=='albums')<section data-list class="mt-8 space-y-4"><h2>آهنگ‌ها و همکاری‌ها</h2>@foreach($tracks as $track)<x-row :track="$track"/>@endforeach{{ $tracks->links() }}</section>@endif
@if(!($tab!=='albums'&&$tracks->count())&&!($tab!=='tracks'&&$albums->count()))<p class="notice">هنوز اثری منتشر نشده است.</p>@endif
</x-layout>
