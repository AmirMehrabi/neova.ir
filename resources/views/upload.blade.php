<x-layout title="بارگذاری">
<form method="post" class="box mx-auto max-w-2xl space-y-5" action="{{ $track?->url()??'/tracks' }}" enctype="multipart/form-data" x-data="uploader" @submit.prevent="send($el)">@csrf
<h1>{{ $track?'ویرایش آهنگ':'بارگذاری آهنگ' }}</h1>
@if($track) @method('PATCH') @else
<label class="cursor-pointer rounded-lg border-2 border-dashed border-white/25 p-8 text-center" @dragover.prevent @drop.prevent="drop($event)">
<x-icon name="upload" class="mx-auto mb-4 size-10 text-accent"/>
فایل موسیقی را اینجا رها کن یا انتخاب کن
<small class="my-2 block text-muted" dir="ltr">MP3 · WAV · FLAC · M4A · OGG · {{ config('neova.audio_mb') }} MB</small>
<input x-ref="file" name="audio" type="file" accept=".mp3,.wav,.flac,.m4a,.ogg" required @change="filename()"></label>
@endif
<a href="/studio/catalog" class="btn">هنرمندان و آلبوم‌ها</a> <a href="/studio/batch" class="btn">بارگذاری گروهی</a>
<x-credits :track="$track"/>
<label>عنوان آهنگ<input x-ref="title" name="title" maxlength="150" value="{{ $track?->title }}" required></label>
<label>کاور<input name="artwork" type="file" accept="image/*" @change="preview=$el.files.length?URL.createObjectURL($el.files[0]):''"></label>
<img x-show="preview" :src="preview||null" alt="" class="size-28 rounded object-cover">
<label>توضیحات<textarea name="description">{{ $track?->description }}</textarea></label>
<label>سبک<select name="genre_id" required>@foreach($genres as $g)<option value="{{ $g->id }}" @selected($track?->genre_id===$g->id)>{{ $g->name }}</option>@endforeach</select></label>
<label>برچسب‌ها با ویرگول<input name="tags" value="{{ $track?->tags->pluck('name')->join('، ') }}"></label>
<label>دسترسی<select name="visibility"><option value="public">عمومی</option><option value="private" @selected($track?->visibility==='private')>خصوصی</option></select></label>
@unless($track)<label><input type="checkbox" name="rights" required> حق انتشار این اثر را دارم.</label>@endunless
<div x-show="busy"><progress class="w-full" max="100" :value="percent"></progress><p x-text="percent===100?'در حال پردازش…':fa(percent)+'٪'"></p></div>
<p role="alert" class="text-orange-300" x-text="error"></p>
<button class="primary" :disabled="busy">{{ $track?'ذخیرهٔ تغییرات':'بارگذاری آهنگ' }}</button>
<a class="ms-4" href="/studio/tracks">مدیریت آهنگ‌ها</a>
</form>
</x-layout>
