<x-layout :title="$direct?'ویرایش اطلاعات':'پیشنهاد ویرایش'">
<div class="mx-auto max-w-3xl space-y-5">
<nav class="flex flex-wrap gap-2">
@can('admin')
<a class="btn" href="/admin/{{ $kind==='track'?'tracks':'albums' }}">مدیریت آرشیو</a>
<a class="btn" href="/admin/revisions?state=all&kind={{ $kind }}&item={{ $item->id }}">تاریخچه این اثر</a>
@else
<a class="btn" href="/studio/edits">ویرایش‌های من</a>
@endcan
@can('view',$item)<a class="btn" href="{{ $item->url() }}">مشاهده اثر</a>@endcan
</nav>
<h1>{{ $direct?'ویرایش اطلاعات':'پیشنهاد ویرایش' }} · {{ $item->title }}</h1>
<p class="text-neutral-300">{{ $item->performer()->name }} · {{ $kind==='track'?'آهنگ':'آلبوم' }}</p>
@unless($direct)<p class="notice">پیشنهاد شما پس از بررسی و تأیید مدیر منتشر می‌شود. در توضیحات، منبع اطلاعات را ذکر کنید.</p>@endunless
<form method="post" class="box space-y-5">@csrf
<input type="hidden" name="version" value="{{ old('version',hash('sha256',json_encode($values))) }}">
<div class="grid gap-4 sm:grid-cols-2">
@foreach($values as $key=>$value)
@if($key==='number')
<p class="text-sm text-neutral-300 sm:col-span-2">اطلاعات فایل در نوا ذخیره می‌شود. تغییر این بخش، ترتیب آلبوم، فایل اصلی یا نمایه هنرمند را تغییر نمی‌دهد.</p>
@endif
<label @class(['sm:col-span-2'=>in_array($key,['title','description'])])>{{ \App\Support\Metadata::LABELS[$key] }}
@if($key==='description')
<textarea name="description" rows="4" dir="auto" maxlength="{{ $kind==='track'?5000:4000 }}">{{ old($key,$value) }}</textarea>
@elseif($key==='genre_id')
<select name="genre_id" required>@foreach($genres as $g)<option value="{{ $g->id }}" @selected(old($key,$value)==$g->id)>{{ $g->name }}</option>@endforeach</select>
@elseif(in_array($key,['disc','number']))
<input type="number" min="1" max="999" name="{{ $key }}" value="{{ old($key,$value) }}">
@else
<input name="{{ $key }}" type="{{ $key==='released_at'?'date':'text' }}" dir="auto" value="{{ old($key,$value) }}" maxlength="{{ in_array($key,['title','label'])?150:($key==='tags'?500:255) }}" @required($key==='title')>
@endif
</label>
@endforeach
</div>
<label>خلاصه تغییرات و منبع (الزامی)<textarea name="summary" required maxlength="700">{{ old('summary') }}</textarea></label>
<button class="primary">{{ $direct?'ذخیره تغییرات':'ارسال برای بررسی' }}</button>
</form>
</div></x-layout>
