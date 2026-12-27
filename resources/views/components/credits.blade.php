@props(['track'=>null])
@php($profiles=\App\Models\Artist::choices(auth()->user())->get())
<label>هنرمند اصلی<select name="artist_id"><option value="">نمایه شخصی من</option>@foreach($profiles as $profile)<option value="{{ $profile->id }}" @selected($track?->artist_id===$profile->id)>{{ $profile->name }}</option>@endforeach</select></label>
<div x-data="{entries:@js($track?->credits->map(fn($a)=>['artist'=>$a->id,'credit'=>$a->pivot->credit])->values()??[])}" class="space-y-3">
<input type="hidden" name="replace_credits" value="1">
<template x-for="(entry,i) in entries"><div class="flex gap-2">
<select :name="'credits['+i+'][artist]'" x-model="entry.artist" aria-label="همکار" required><option value="">همکار</option>@foreach(\App\Models\Artist::listed()->orderBy('name')->get() as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
<select :name="'credits['+i+'][credit]'" x-model="entry.credit" aria-label="نقش"><option value="featured">خواننده مهمان</option><option value="producer">تهیه‌کننده</option><option value="composer">آهنگساز</option><option value="lyrics">ترانه‌سرا</option></select>
<button type="button" class="btn" @click="entries.splice(i,1)">حذف</button></div></template>
<button class="btn" type="button" @click="entries.push({artist:'',credit:'featured'})">+ افزودن همکار</button>
<small class="block text-muted">همکاری با هنرمند دیگر پس از تأیید نمایش داده می‌شود.</small>
</div>
