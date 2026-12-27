<template x-if="current"><section class="fixed inset-x-0 bottom-14 z-30 border-t border-white/15 bg-[#202020] lg:bottom-0" aria-label="پخش‌کننده">
<div class="mx-auto flex h-16 max-w-[1240px] items-center gap-3 px-4 sm:gap-5">
<div dir="ltr" class="flex items-center gap-3">
<button @click="step(-1)" aria-label="آهنگ قبلی"><x-icon name="skip-back" class="fill-current"/></button>
<button @click="toggle()" aria-label="پخش یا مکث"><x-icon name="play" class="fill-current" x-show="!playing"/><x-icon name="pause" class="fill-current" x-show="playing"/></button>
<button @click="step(1)" aria-label="آهنگ بعدی"><x-icon name="skip-forward" class="fill-current"/></button>
<button class="hidden sm:block" @click="shuffle=!shuffle;persist()" :aria-pressed="shuffle" aria-label="پخش تصادفی"><x-icon name="shuffle"/></button>
<button class="hidden sm:block" @click="repeat=(repeat+1)%3;persist()" :aria-pressed="repeat!==0" aria-label="تکرار"><x-icon name="repeat"/><small x-text="['','۱','همه'][repeat]"></small></button></div>
<div dir="ltr" class="absolute inset-x-0 top-0 flex flex-1 items-center gap-3 text-xs sm:static">
<span class="hidden text-accent sm:block" x-text="time(elapsed)"></span>
<input aria-label="زمان پخش" type="range" min="0" step=".1" :max="current.duration" :value="elapsed" @input="seekTo(+$el.value)" class="h-1 w-full min-w-0">
<span class="hidden sm:block" x-text="time(current.duration)"></span></div>
<div class="hidden items-center gap-2 md:flex">
<button @click="mute()" aria-label="قطع یا وصل صدا"><x-icon name="volume-2" x-show="volume"/><x-icon name="volume-x" x-show="!volume"/></button>
<input aria-label="بلندی صدا" type="range" dir="ltr" class="h-1 w-20" :value="volume" @input="setVolume(+$el.value)"></div>
<img class="size-9 rounded" :src="current.cover" alt="">
<div class="min-w-0 flex-1 truncate text-sm sm:max-w-36"><a :href="current.url" x-text="current.title"></a><a :href="current.profile" class="block text-xs text-muted" x-text="waiting?'در حال بارگیری…':current.artist"></a></div>
<button @click="react('like',current)" :aria-pressed="liked.includes(current.id)" aria-label="پسندیدن آهنگ"><x-icon name="heart" ::class="liked.includes(current.id)&&'fill-current'"/></button>
<button @click="open('queue','صف پخش')" aria-label="صف پخش"><x-icon name="list-music"/></button>
<button @click="stop()" aria-label="بستن پخش‌کننده"><x-icon name="x"/></button>
</div></section></template>
