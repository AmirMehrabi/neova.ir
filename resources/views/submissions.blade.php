<x-layout :title="$admin?'بررسی مشارکت‌ها':'آثار و مشارکت‌های من'">
@php($states=['draft'=>'پیش‌نویس','pending'=>'در انتظار تأیید','changes'=>'نیازمند اصلاح','processing'=>'در حال پردازش','published'=>'منتشر شده','failed'=>'ناموفق','rejected'=>'رد شده'])
<div class="mx-auto max-w-4xl space-y-4">
<h1>{{ $admin?'بررسی مشارکت‌ها':'آثار و مشارکت‌های من' }}</h1>
<nav class="tabs"><a href="/upload">+ بارگذاری</a><a href="{{ request()->url() }}">همه</a>
@foreach($states as $state=>$label)<a href="?state={{ $state }}" @class(['chosen'=>request('state')===$state])>{{ $label }}</a>@endforeach</nav>
@forelse($items as $item)
@php($data=json_decode($item->payload??'{}',true))
<article class="box flex flex-wrap items-center justify-between gap-4">
<div><h2>{{ ($data['format']??'single')==='single'?($data['rows'][0]['title']??'بدون عنوان'):($data['title']??'بدون عنوان') }}</h2>
<p class="text-sm text-muted">{{ '@'.$item->username }} · {{ count($data['rows']??[]) }} آهنگ · {{ $item->updated_at }}</p></div>
<span class="text-orange-300">{{ $states[$item->state] }}</span>
<a class="btn" href="{{ $item->destination??'/studio/releases/'.$item->id }}">{{ $item->destination?'مشاهده اثر':'باز کردن' }}</a>
</article>
@empty<p class="notice">هنوز اثری در این بخش نیست.</p>@endforelse
{{ $items->links() }}
</div></x-layout>
