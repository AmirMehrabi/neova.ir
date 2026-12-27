@props(['playlist'=>null])
<form action="{{ $playlist?->url()??'/playlists' }}" method="post" enctype="multipart/form-data" class="space-y-4">@csrf
@if($playlist) @method('PATCH') @else
<select name="type" aria-label="نوع"><option value="playlist">لیست پخش</option><option value="album">آلبوم · فقط آهنگ‌های خودت</option></select>
<template x-if="selected"><input type="hidden" name="track_id" :value="selected.id"></template>
@endif
<label>عنوان<input name="title" value="{{ $playlist?->title }}" required maxlength="150"></label>
<label>توضیحات<textarea name="description">{{ $playlist?->description }}</textarea></label>
<label>کاور<input name="artwork" type="file" accept="image/*"></label>
<label>تاریخ انتشار<input name="released_at" type="date" value="{{ $playlist?->released_at }}"></label>
<select name="visibility" aria-label="دسترسی"><option value="public">عمومی</option><option value="private" @selected($playlist?->visibility==='private')>خصوصی</option></select>
<button class="primary">ذخیره</button></form>
