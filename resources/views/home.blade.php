<x-layout>
<div x-data="{show:!localStorage.getItem('neo.banner')}" x-show="show" class="relative -mt-6 mb-7 flex min-h-16 items-center justify-center gap-3 rounded-sm border border-white/10 bg-[#303030] px-9 py-3 text-center text-sm sm:-mx-4">
<x-icon name="zap" class="size-6 fill-violet-500 text-violet-500"/>
<div><b>صدایت را به گوش همه برسان!</b> اولین آهنگت را در نوا منتشر کن. <a class="text-blue-300" href="/upload">بارگذاری آهنگ</a>
@if(app()->isLocal() && $new->contains(fn($t)=>str_starts_with($t->slug,'demo-')))<span class="ms-2 text-xs text-muted">· آهنگ‌های نمونه حاوی صدای آزمایشی‌اند</span>@endif</div>
<button aria-label="بستن نوار" class="absolute end-3 text-muted" @click="show=false;localStorage.setItem('neo.banner',1)"><x-icon name="x"/></button></div>
<div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_min(27%,324px)] lg:gap-12">
<div class="min-w-0 space-y-12 sm:space-y-[68px]">
@if(!$new->count())<div class="box"><h1>به نوا خوش آمدی</h1><a href="/upload">اولین آهنگ را منتشر کن ←</a></div>@endif
<x-shelf title="پیشنهادهای مخصوص تو" :items="$picks"/>
<x-shelf title="اخیراً گوش داده‌ای" :items="$history"/>
@guest<div x-show="recent.length" x-cloak><h2 class="mb-4">اخیراً گوش داده‌ای</h2><div class="shelf flex gap-6 overflow-x-auto"><template x-for="t in recent"><article><button @click="start(t,recent)"><img class="rounded" :src="t.cover" alt=""></button><a :href="t.url" class="block" x-text="t.title"></a></article></template></div></div>@endguest
<x-shelf title="محبوب‌ترین‌های هفته" :items="$trending"/>
<x-shelf title="میکس‌های مخصوص تو" :items="$mixes" :mix="true"/>
@if($hero=$featured->last())
<a href="{{ $hero->url() }}" class="relative flex min-h-56 items-center justify-between overflow-hidden rounded bg-gradient-to-l from-[#40172b] to-[#100d19] p-6 sm:p-9">
<div><span class="text-sm text-orange-200">منتخب نوا</span><h2 class="my-3 text-3xl">{{ $hero->title }}</h2><p>{{ $hero->performer()->name }}</p></div>
<img class="w-2/5 max-w-48 rounded shadow-2xl" src="{{ $hero->cover() }}" alt=""></a>
@endif
<x-shelf title="تازه منتشر شده" :items="$new"/>
<x-shelf title="آلبوم‌های پیشنهادی" :items="$albums"/>
<x-shelf title="هنرمندان پیشنهادی" :items="$artists"/>
<x-shelf title="پسندیده‌شده توسط دوستان" :items="$friends"/>
<x-shelf title="رادیوهای پیشنهادی" :items="$radio"/>
<x-shelf title="منتخب نوا" :items="$featured"/>
</div>
<x-sidebar :artists="$artists" :likes="$likes" :history="$history" :new="$new"/>
</div></x-layout>
