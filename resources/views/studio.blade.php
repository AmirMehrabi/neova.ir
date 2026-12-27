<x-layout title="استودیوی هنرمندان">
<h1>استودیوی هنرمندان</h1>
<nav class="tabs"><a href="/studio/edits">ویرایش‌های من</a><a href="/studio/submissions">آثار و مشارکت‌های من</a><a href="/studio/catalog">هنرمندان و آلبوم‌ها</a><a href="/studio/batch">بارگذاری گروهی</a>@foreach(['overview'=>'مرور کلی','tracks'=>'آهنگ‌ها','stats'=>'آمار'] as $key=>$name)<a href="/studio/{{ $key }}" class="{{ $key===$tab?'chosen':'' }}">{{ $name }}</a>@endforeach<a href="/upload">+ بارگذاری</a></nav>
@if($tab!=='tracks')
<div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-5">@foreach($stats as $name=>$number)<div class="box">{{ $name }}<b class="mt-2 block text-2xl">{{ \App\Support\Persian::num($number) }}</b></div>@endforeach</div>
<section class="box mb-6">
<h2>پخش روزانه</h2><nav class="tabs"><a href="/studio/catalog">هنرمندان و آلبوم‌ها</a><a href="/studio/batch">بارگذاری گروهی</a>@foreach([7=>'۷ روز',30=>'۳۰ روز',0=>'همیشه'] as $d=>$name)<a class="{{ $days===$d?'chosen':'' }}" href="?days={{ $d }}">{{ $name }}</a>@endforeach</nav>
<div class="flex h-40 items-end gap-1 overflow-x-auto" dir="ltr">
@forelse($daily as $day=>$value)
<div class="min-w-10 flex-1 text-center text-xs"><span>{{ \App\Support\Persian::num($value) }}</span><div class="my-2 rounded-t bg-accent" style="height:{{ round(105*$value/$daily->max()) }}px"></div><small x-text="date('{{ $day }}')"></small></div>
@empty<p>هنوز پخشی ثبت نشده است.</p>@endforelse
</div></section>@endif
<div data-list class="space-y-4">
@forelse($tracks as $t)
<article class="box flex flex-wrap items-center gap-4">
<img class="size-16 rounded" src="{{ $t->cover(true) }}" alt=""><div class="min-w-0 flex-1">
<b>{{ $t->title }}</b><p class="text-sm text-muted">{{ $t->hidden?'محدود شده':($t->visibility==='public'?'عمومی':'خصوصی') }} · {{ \App\Support\Persian::num($t->period) }} پخش · {{ \App\Support\Persian::num($t->likes_count) }} پسند · {{ \App\Support\Persian::num($t->comments_count) }} نظر</p></div>
@if($t->processing_status==='ready'&&!$t->hidden)<a class="btn" href="{{ $t->url() }}">مشاهده</a>
@elseif($t->processing_status==='failed')<p>{{ $t->processing_error }}</p><form method="post" action="{{ $t->url() }}/retry">@csrf<button class="btn">تلاش مجدد</button></form>
@elseif(!$t->hidden)<span x-data="processing('{{ $t->url() }}')">در حال پردازش…</span>@endif
<a href="/studio/tracks/{{ $t->slug }}/edit" class="btn">ویرایش</a>
<form action="{{ $t->url() }}" method="post" onsubmit="return confirm('آهنگ حذف شود؟')">@csrf @method('DELETE')<button class="text-red-300">حذف</button></form>
</article>@empty<p class="notice">هنوز آهنگی بارگذاری نکرده‌ای.</p>@endforelse
{{ $tracks->links() }}</div></x-layout>
