<div x-data="audioPreview" x-effect="loadFile(row.file)" class="relative overflow-hidden rounded-xl border border-white/10 bg-gradient-to-bl from-[#393444] to-[#201c1a] p-4">
<template x-if="row.cover"><img :src="row.cover" alt="" class="absolute inset-0 size-full object-cover opacity-20 blur-3xl"></template>
<div class="relative grid grid-cols-[5rem_minmax(0,1fr)] items-center gap-4 sm:grid-cols-[9rem_minmax(0,1fr)]">
<div class="grid aspect-square place-items-center overflow-hidden rounded-lg bg-black/30 shadow-lg sm:row-span-2">
<template x-if="row.cover"><img class="size-full object-cover" :src="row.cover" alt="کاور آهنگ"></template>
<x-icon x-show="!row.cover" name="disc-3" class="size-12 text-accent"/>
</div>
<div class="min-w-0 space-y-1">
<div class="flex flex-wrap items-center gap-2 text-xs">
{{ $slot }}
<span class="rounded bg-black/30 px-2 py-1 uppercase" dir="ltr" x-text="row.file.name.split('.').pop()"></span>
<span dir="ltr" x-text="(row.file.size / 1048576).toFixed(2) + ' MB'"></span>
<span dir="ltr" x-show="row.seconds" x-text="time(row.seconds)"></span>
<span class="text-orange-300" x-show="row.duplicate">احتمال تکراری بودن</span>
</div>
<h2 class="truncate text-lg font-bold" dir="auto" x-text="row.title || row.file.name"></h2>
<p class="break-words text-sm text-gray-200" x-text="[row.artist,row.album,row.genre,row.number && 'قطعه ' + row.number,row.disc && 'دیسک ' + row.disc].filter(Boolean).join(' · ')"></p>
<p class="break-all text-xs text-gray-300" dir="auto" x-text="row.filename || row.file.name"></p>
</div>
<div class="col-span-2 min-w-0 sm:col-span-1">
<audio controls preload="none" dir="ltr" class="h-10 w-full [color-scheme:dark]" :aria-label="'پیش‌نمایش ' + row.title" x-on:error="unsupported=true"></audio>
<p x-show="unsupported" class="mt-2 text-sm text-orange-300">مرورگر نمی‌تواند این فایل را پخش کند.</p>
</div>
</div>
</div>
