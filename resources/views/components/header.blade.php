<header class="fixed inset-x-0 top-0 z-30 bg-base">
<div class="mx-auto flex h-[52px] max-w-[1240px] items-center gap-3 px-4 text-sm font-semibold text-muted lg:gap-6">
<a href="/" class="flex items-center gap-1 text-white" aria-label="نوا">
<svg width="37" height="32" viewBox="0 0 37 32" stroke="currentColor" stroke-width="3.7" stroke-linecap="round"><path d="M3 14v5m6-10v14m6-20v26m6-21v16m6-13v10m6-7v4"/></svg>
<span class="text-2xl font-black">نوا</span></a>
<nav class="fixed inset-x-0 bottom-0 flex h-14 justify-around border-t border-white/10 bg-base lg:static lg:h-full lg:gap-5 lg:border-0">
@foreach(['خانه'=>['/','house'],'فید'=>['/feed','radio'],'کتابخانه'=>['/library','library'],'بارگذاری'=>['/upload','upload']] as $label=>[$url,$icon])
<a href="{{ $url }}" class="flex flex-col items-center justify-center gap-1 border-b-2 px-2 text-xs lg:text-sm {{ $loop->last?'lg:hidden':'' }}" :class="path==='{{ $url }}'?'border-white text-white':'border-transparent'"><x-icon :name="$icon" class="lg:hidden"/>{{ $label }}</a>
@endforeach
</nav>
<form action="/search" class="relative min-w-0 flex-1" @submit.prevent="search.submit()" @click.outside="search.open=false">
<input type="search" name="q" x-model="search.q" @input.debounce.250ms="search.find()" @focus="search.find()" @keydown.down.prevent="search.move(1)" @keydown.up.prevent="search.move(-1)" autocomplete="off" class="h-9 w-full rounded-sm bg-[#303030] ps-4 pe-10 text-white placeholder:text-muted" placeholder="جستجو" aria-label="جستجو">
<button class="absolute end-3 top-2" aria-label="اجرای جستجو"><x-icon name="search"/></button>
<div x-cloak x-show="search.open" class="pop fixed inset-x-3 top-14 sm:absolute sm:inset-x-0 sm:top-11">
<template x-for="(hit,i) in search.items"><a :href="hit.url" :class="search.index===i?'bg-white/15':''" @click="search.remember()" x-text="hit.title"></a></template>
<a :href="'/search?q='+encodeURIComponent(search.q)">مشاهدهٔ همهٔ نتایج</a>
</div></form>
<a href="/upload" class="hidden items-center gap-2 text-accent lg:flex"><x-icon name="upload"/>بارگذاری</a>
@guest
<a href="/login" class="text-white">ورود</a><a href="/register" class="btn hidden sm:block">ثبت‌نام</a>
@else
<a href="/studio" class="hidden lg:block">استودیوی هنرمندان</a>
<div class="relative" @click.outside="bells=false">
<button aria-label="اعلان‌ها" class="relative mt-1" @click="bells=!bells;alerts()"><x-icon name="bell"/><small x-cloak x-show="unread" x-text="fa(unread)" class="absolute -end-1 -top-2 rounded-full bg-accent px-1 text-black"></small></button>
<div x-cloak x-show="bells" class="pop absolute -end-12 top-10 w-72">
<template x-for="n in notifications"><a :href="n.data.url" @click="read(n.id)" x-text="n.data.message"></a></template><a href="/notifications">همهٔ اعلان‌ها</a>
</div></div>
<div class="relative" @click.outside="menu=false"><button aria-label="حساب من" class="flex items-center gap-2" @click="menu=!menu"><img class="size-8 rounded-full object-cover" src="{{ auth()->user()->avatar() }}" alt=""><x-icon name="chevron-down" class="hidden sm:block"/></button>
<div x-cloak x-show="menu" class="pop absolute end-0 top-11 w-52">
<a href="{{ auth()->user()->url() }}">{{ auth()->user()->name }}</a>
<a href="/settings">تنظیمات حساب</a><a href="/studio">استودیوی هنرمندان</a>
@can('admin')<a href="/admin">مدیریت نوا</a>@endcan
<form method="post" action="/logout" @submit="forget()">@csrf<button class="p-3 text-orange-300">خروج از حساب</button></form>
</div></div>
@endguest
</div></header>
