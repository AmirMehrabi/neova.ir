@props(['playlist'=>null])
<form action="{{ $playlist?->url()??'/playlists' }}" method="post" enctype="multipart/form-data" class="space-y-4">@csrf
@if($playlist) @method('PATCH') @else
<select name="type" aria-label="نوع"><option value="playlist">لیست پخش</option><option value="album">آلبوم · فقط آهنگ‌های خودت</option></select>
@if(auth()->user()?->hasVerifiedEmail())
<label>هنرمند برای آلبوم<select name="artist_id"><option value="">نمایه شخصی من</option>@foreach(\App\Models\Artist::choices(auth()->user())->get() as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></label>
@endif
<template x-if="selected"><input type="hidden" name="track_id" :value="selected.id"></template>
@endif
<label>عنوان<input name="title" value="{{ $playlist?->title }}" required maxlength="150"></label>
<label>توضیحات<textarea name="description">{{ $playlist?->description }}</textarea></label>
<label>کاور<input name="artwork" type="file" accept="image/*"></label>
@if($playlist?->album)
<label>ناشر<input name="label" value="{{ $playlist->album->label }}"></label>
<label>نوع انتشار<select name="format">@foreach(\App\Models\Album::FORMATS as $key=>$label)<option value="{{ $key }}" @selected($key===$playlist->album->format)>{{ $label }}</option>@endforeach</select></label>
@endif
<label>تاریخ انتشار<input name="released_at" type="date" value="{{ $playlist?->released_at }}"></label>
<select name="visibility" aria-label="دسترسی"><option value="public">عمومی</option><option value="private" @selected($playlist?->visibility==='private')>خصوصی</option></select>
<button class="primary">ذخیره</button></form>
