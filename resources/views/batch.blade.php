<x-layout title="بارگذاری گروهی">
<section class="mx-auto max-w-4xl space-y-6" x-data="batchUpload">
<h1>بارگذاری گروهی آلبوم</h1>
<a class="btn" href="/studio/catalog">+ ساخت آلبوم یا مدیریت هنرمندان</a>
@if($lists->count())
<form class="box space-y-5" @submit.prevent="sendBatch($el)">@csrf
<fieldset class="space-y-4" :disabled="busy || rows.some(r=>r.done)">
<label>آلبوم خصوصی<select name="album_id" required x-ref="albums">@foreach($lists as $list)<option data-url="/albums/{{ $list->slug }}" data-artist="{{ $list->album->artist_id }}" data-title="{{ $list->title }}" data-name="{{ $list->performer()->name }}" value="{{ $list->id }}" @selected(request('album')==$list->id)>{{ $list->performer()->name }} · {{ $list->title }}</option>@endforeach</select></label>
<label>سبک<select name="genre_id" required>@foreach($genres as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></label>
<label class="block rounded border border-dashed border-white/30 p-6">انتخاب چند فایل صوتی · حداکثر ۳۰ آهنگ در هر نوبت
<input type="file" multiple accept=".wav,.mp3,.ogg,.flac,.m4a" @change="inspectFiles($event.target.files)"></label>
</fieldset>
<p class="text-orange-300" x-text="notice"></p>
<template x-for="(row,i) in rows" :key="row.key"><div class="space-y-2 border-b border-white/10 py-3">
<div class="flex items-center gap-3"><template x-if="row.cover"><img :src="row.cover" class="size-14 rounded" alt=""></template>
<input required x-model="row.title" aria-label="عنوان آهنگ" :disabled="busy||row.done">
<label class="shrink-0">دیسک<input class="max-w-16" type="number" min="1" max="999" x-model="row.disc" :disabled="busy||row.done"></label>
<button type="button" class="btn" :disabled="busy||!i||row.done||rows[i-1]?.done" @click="rows.splice(i-1,0,rows.splice(i,1)[0])">↑</button>
<button type="button" class="btn" :disabled="busy||row.done" @click="rows.splice(i,1)">×</button></div>
<p class="text-sm text-muted" x-text="[i+1,row.artist,row.album,row.seconds+' ثانیه',row.duplicate?'احتمال تکراری بودن':'',row.status].filter(Boolean).join(' · ')"></p>
</div></template>
<label><input required name="rights" type="checkbox"> مجوز انتشار همه آثار را دارم.</label>
<button class="primary" :disabled="busy||!rows.length||rows.every(row=>row.done)">بارگذاری در پیش‌نویس</button>
<a class="btn" x-show="destination" :href="destination">بررسی ترتیب و انتشار</a>
</form>
@else<p class="notice">ابتدا یک آلبوم خصوصی ایجاد کنید.</p>@endif
</section></x-layout>
