<x-layout title="بارگذاری گروهی">
<section class="mx-auto max-w-4xl space-y-6" x-data="batchUpload">
<h1>بارگذاری گروهی آلبوم</h1>
<a class="btn" href="/studio/catalog">+ ساخت آلبوم یا مدیریت هنرمندان</a>
@if($lists->count())
<form class="box space-y-5" @submit.prevent="sendBatch($el)">@csrf
<fieldset class="space-y-4" :disabled="busy || rows.some(r=>r.done)">
<label>آلبوم خصوصی<select name="album_id" required x-ref="albums">@foreach($lists as $list)<option data-url="/albums/{{ $list->slug }}" data-artist="{{ $list->album->artist_id }}" data-title="{{ $list->title }}" data-name="{{ $list->performer()->name }}" value="{{ $list->id }}" @selected(request('album')==$list->id)>{{ $list->performer()->name }} · {{ $list->title }}</option>@endforeach</select></label>
<label>سبک پیش‌فرض<select x-ref="genres" name="genre_id" required>@foreach($genres as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></label>
<label class="block rounded border border-dashed border-white/30 p-6">انتخاب چند فایل صوتی · حداکثر ۳۰ آهنگ در هر نوبت
<input type="file" multiple accept=".wav,.mp3,.ogg,.flac,.m4a" @change="inspectFiles($event.target.files)"></label>
</fieldset>
<p class="text-orange-300" x-text="notice"></p>
<div x-show="rows.length" class="flex items-center justify-between border-b border-white/10 pb-3 font-bold" aria-live="polite">
<span x-text="fa(rows.length)+' آهنگ'"></span>
<span dir="ltr" class="text-muted" x-text="time(rows.reduce((total,row)=>total+row.seconds,0))"></span>
</div>
<template x-for="(row,i) in rows" :key="row.key"><div class="space-y-4 border-b border-white/10 pb-5">
<x-upload-preview>
<span class="rounded bg-accent px-2 py-1 font-bold text-black" x-text="fa(i+1)"></span>
<span aria-live="polite" x-text="row.status"></span>
</x-upload-preview>
<div class="flex flex-wrap items-end gap-3">
<label class="min-w-40 flex-1">عنوان آهنگ<input required maxlength="150" x-model="row.title" :disabled="busy||row.done"></label>
<label class="shrink-0">دیسک<input class="max-w-16" type="number" min="1" max="999" x-model="row.disc" :disabled="busy||row.done"></label>
<button type="button" class="btn" :disabled="busy||!i||row.done||rows[i-1]?.done" @click="rows.splice(i-1,0,rows.splice(i,1)[0])" aria-label="انتقال به بالا">↑</button>
<button type="button" class="btn" :disabled="busy||row.done" aria-label="حذف آهنگ" @click="removeRow(i)">×</button></div>
<fieldset class="grid gap-3 sm:grid-cols-2" :disabled="busy||row.done">
<label>سبک<select x-model="row.genreId"><option value="">سبک پیش‌فرض</option>@foreach($genres as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></label>
<label>برچسب‌ها با ویرگول<input x-model="row.tags"></label>
<label>توضیحات<textarea maxlength="5000" x-model="row.description"></textarea></label>
<label>کاور<input type="file" accept="image/*" @change="changeCover(row,$el.files[0])">
<button type="button" class="btn" x-show="row.cover" @click.prevent="changeCover(row,null);$el.previousElementSibling.value=''">حذف کاور</button></label>
</fieldset>

</div></template>
<label><input required name="rights" type="checkbox"> مجوز انتشار همه آثار را دارم.</label>
<button class="primary" :disabled="busy||!rows.length||rows.every(row=>row.done)">بارگذاری در پیش‌نویس</button>
<a class="btn" x-show="destination" :href="destination">بررسی ترتیب و انتشار</a>
</form>
@else<p class="notice">ابتدا یک آلبوم خصوصی ایجاد کنید.</p>@endif
</section></x-layout>
