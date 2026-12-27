<x-layout title="بارگذاری">
<form method="post" class="box mx-auto max-w-2xl space-y-5" action="{{ $track?->url()??'/tracks' }}" enctype="multipart/form-data" x-data="uploader" @submit.prevent="send($el)">@csrf
<h1>{{ $track?'ویرایش آهنگ':'بارگذاری آهنگ' }}</h1>
@if($track) @method('PATCH') @else
<label class="cursor-pointer rounded-lg border-2 border-dashed border-white/25 p-8 text-center" @dragover.prevent @drop.prevent="drop($event)">
<x-icon name="upload" class="mx-auto mb-4 size-10 text-accent"/>
فایل موسیقی را اینجا رها کن یا انتخاب کن
<small class="my-2 block text-muted" dir="ltr">MP3 · WAV · FLAC · M4A · OGG · {{ config('neova.audio_mb') }} MB</small>
<input x-ref="file" name="audio" type="file" accept=".mp3,.wav,.flac,.m4a,.ogg" required @change="filename()" :disabled="busy || inspecting"></label>
<template x-if="row.file"><x-upload-preview>
<span class="text-orange-300" aria-live="polite" x-text="inspecting?'در حال خواندن اطلاعات…':'پیش‌نمایش'"></span>
</x-upload-preview></template>
@endif
<a href="/studio/catalog" class="btn">هنرمندان و آلبوم‌ها</a> <a href="/studio/batch" class="btn">بارگذاری گروهی</a>
<fieldset class="space-y-5" :disabled="inspecting || busy">
<x-credits :track="$track"/>
<label>عنوان آهنگ<input @input="row.title=$el.value" name="title" maxlength="150" value="{{ $track?->title }}" required></label>
<label>کاور<input x-ref="artwork" name="artwork" type="file" accept="image/*" @change="changeCover(row,$el.files[0])"></label>
<img x-show="row.cover && !row.file" :src="row.cover||null" alt="" class="size-28 rounded object-cover">
<button type="button" class="btn" x-show="row.cover" @click="changeCover(row,null); $refs.artwork.value=''">حذف کاور</button>
<label>توضیحات<textarea maxlength="5000" name="description">{{ $track?->description }}</textarea></label>
<label>سبک<select name="genre_id" required>@foreach($genres as $g)<option value="{{ $g->id }}" @selected($track?->genre_id===$g->id)>{{ $g->name }}</option>@endforeach</select></label>
<label>برچسب‌ها با ویرگول<input name="tags" value="{{ $track?->tags->pluck('name')->join('، ') }}"></label>
<label>دسترسی<select name="visibility"><option value="public">عمومی</option><option value="private" @selected($track?->visibility==='private')>خصوصی</option></select></label>
@unless($track)<label><input type="checkbox" name="rights" required> حق انتشار این اثر را دارم.</label>@endunless
</fieldset>
<div x-show="busy"><progress class="w-full" max="100" :value="percent"></progress><p x-text="percent===100?'در حال پردازش…':fa(percent)+'٪'"></p></div>
<p role="alert" class="text-orange-300" x-text="error"></p>
<button class="primary" :disabled="busy || inspecting">{{ $track?'ذخیرهٔ تغییرات':'بارگذاری آهنگ' }}</button>
<a class="ms-4" href="/studio/tracks">مدیریت آهنگ‌ها</a>
</form>
</x-layout>
