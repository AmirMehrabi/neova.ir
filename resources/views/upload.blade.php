<x-layout title="بارگذاری">
<form method="post" class="box mx-auto max-w-2xl space-y-5" action="{{ $track->url() }}" enctype="multipart/form-data" x-data="uploader" @submit.prevent="send($el)">@csrf
<h1>ویرایش آهنگ</h1>
@method('PATCH')
<a href="/studio/catalog" class="btn">هنرمندان و آلبوم‌ها</a> <a href="/studio/batch" class="btn">بارگذاری گروهی</a>
<fieldset class="space-y-5" :disabled="busy">
<x-credits :track="$track"/>
<label>عنوان آهنگ<input @input="row.title=$el.value" name="title" maxlength="150" value="{{ $track?->title }}" required></label>
@php($metadata=json_decode($track->metadata??'{}',true))
<details><summary>اطلاعات فایل</summary>
<div class="grid gap-3 sm:grid-cols-2">
@foreach(\App\Models\Track::FILE_FIELDS as $key=>$label)
<label>{{ $label }}<input name="metadata[{{ $key }}]" maxlength="255" dir="auto" value="{{ $metadata[$key]??'' }}"></label>
@endforeach
@foreach(['number'=>'شماره','disc'=>'دیسک'] as $key=>$label)
<label>{{ $label }}<input name="metadata[{{ $key }}]" type="number" min="1" max="999" value="{{ $metadata[$key]??'' }}"></label>
@endforeach
</div></details>
<label>کاور<input x-ref="artwork" name="artwork" type="file" accept="image/*" @change="changeCover(row,$el.files[0])"></label>
<img x-show="row.cover && !row.file" :src="row.cover||null" alt="" class="size-28 rounded object-cover">
<button type="button" class="btn" x-show="row.cover" @click="changeCover(row,null); $refs.artwork.value=''">حذف کاور</button>
<label>توضیحات<textarea maxlength="5000" name="description">{{ $track?->description }}</textarea></label>
<label>سبک<select name="genre_id" required>@foreach($genres as $g)<option value="{{ $g->id }}" @selected($track?->genre_id===$g->id)>{{ $g->name }}</option>@endforeach</select></label>
<label>برچسب‌ها با ویرگول<input name="tags" value="{{ $track?->tags->pluck('name')->join('، ') }}"></label>
<label>دسترسی<select name="visibility"><option value="public">عمومی</option><option value="private" @selected($track?->visibility==='private')>خصوصی</option></select></label>
</fieldset>
<div x-show="busy"><progress class="w-full" max="100" :value="percent"></progress><p x-text="percent===100?'در حال پردازش…':fa(percent)+'٪'"></p></div>
<p role="alert" class="text-orange-300" x-text="error"></p>
<button class="primary" :disabled="busy">ذخیرهٔ تغییرات</button>
<a class="ms-4" href="/studio/tracks">مدیریت آهنگ‌ها</a>
</form>
</x-layout>
