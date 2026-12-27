<x-layout :title="$admin?'تاریخچه ویرایش‌ها':'ویرایش‌های من'">
@php
$states=['pending'=>'در انتظار بررسی','approved'=>'تأیید شده','rejected'=>'رد شده','direct'=>'ویرایش مستقیم','reverted'=>'بازگردانی','all'=>'همه'];
$base=$admin?'/admin/revisions':'/studio/edits';
$display=fn($key,$value)=>$key==='genre_id'?($genres[$value]??'سبک حذف شده'):($value===null||$value===''?'بدون مقدار':$value);
@endphp
<div class="space-y-5">
<h1>{{ $admin?'تاریخچه ویرایش‌ها':'ویرایش‌های من' }}</h1>
@if($revision)
<a class="btn" href="/admin/revisions">صف بررسی</a>
@else
<form class="flex flex-wrap items-end gap-3" role="search">
<label class="min-w-40 flex-1">نام اثر {{ $admin?'یا شناسه کاربر':'' }}<input name="q" value="{{ request('q') }}"></label>
<label>وضعیت<select name="state">@foreach($states as $key=>$text)<option @selected($state===$key) value="{{ $key }}">{{ $text }}</option>@endforeach</select></label>
@if(request('item'))<input type="hidden" name="item" value="{{ request()->integer('item') }}"><input type="hidden" name="kind" value="{{ request('kind') }}">@endif
<button class="primary">جستجو</button><a class="btn" href="{{ $base }}?state=all">همه ویرایش‌ها</a>
</form>
@endif
@forelse($items as $row)
@php
$changes=json_decode($row->changes,true);
$original=json_decode($row->original,true);
$pending=$row->state==='pending';
$conflict=false;
@endphp
<article class="box space-y-4 break-words">
<div class="flex flex-wrap items-center justify-between gap-3">
<div><p class="text-sm text-muted">{{ $row->kind==='track'?'آهنگ':'آلبوم' }} · نسخه {{ $row->id }}</p><h2>{{ $row->title }}</h2></div>
<strong class="rounded-md bg-white/10 px-3 py-2 text-sm">{{ $states[$row->state] }}</strong>
</div>
<p class="text-sm text-neutral-300"><bdi>{{ '@'.$row->username }}</bdi> · <time dir="ltr">{{ $row->created_at }}</time></p>
<p class="whitespace-pre-line">{{ $row->summary }}</p>
@if($admin && !$revision)
<p class="text-sm text-muted">{{ collect(array_keys($changes))->map(fn($field)=>\App\Support\Metadata::LABELS[$field])->join('، ') }}</p>
<a class="primary" href="/admin/revisions/{{ $row->id }}">{{ $pending?'مقایسه و بررسی':'مشاهده تغییرات' }} <span class="sr-only">{{ $row->title }} نسخه {{ $row->id }}</span></a>
@else
@foreach($changes as $field=>$value)
@php($different=$revision && $current && (string)$current[$field]!==(string)($pending?$original[$field]:$value))
<h3 class="font-bold">{{ \App\Support\Metadata::LABELS[$field] }}</h3>
<dl class="grid gap-2 sm:grid-cols-2">
@foreach(['قبل'=>$original[$field],$pending?'پیشنهاد':'مقدار ثبت‌شده'=>$value] as $label=>$text)
<div class="min-w-0 rounded-lg bg-white/5 p-3"><dt class="mb-1 text-sm {{ $loop->first?'text-neutral-300':'text-orange-300' }}">{{ $label }}</dt><dd class="whitespace-pre-wrap [overflow-wrap:anywhere]" dir="auto">{{ $display($field,$text) }}</dd></div>
@endforeach
@if($different)
@php($conflict=true)
<div class="rounded-lg border border-orange-300/50 p-3 sm:col-span-2"><dt>مقدار فعلی تغییر کرده است</dt><dd dir="auto">{{ $display($field,$current[$field]) }}</dd></div>
@endif
</dl>
@endforeach
@endif
@if($row->reviewed_at)<p class="text-sm text-neutral-300">بررسی توسط <bdi>{{ '@'.$row->reviewer }}</bdi> · <time dir="ltr">{{ $row->reviewed_at }}</time> · {{ $row->feedback }}</p>@endif
@if($revision)
<div class="flex flex-wrap gap-2">
<a class="btn" href="/admin/revisions?state=all&kind={{ $row->kind }}&item={{ $row->item_id }}">همه نسخه‌های اثر</a>
@if($current)<a class="btn" href="/metadata/{{ $row->kind }}/{{ $row->item_id }}">ویرایش نسخه فعلی</a>@else<p>اثر حذف شده است.</p>@endif
</div>
@if($conflict)<p role="alert">برای حفظ تغییرات جدید، اعمال این نسخه ممکن نیست.</p>@endif
@if($pending || ($row->state!=='rejected' && !$conflict && $current))
<form method="post" class="space-y-3">@csrf
<label>{{ $pending?'توضیح تصمیم برای کاربر':'دلیل بازگردانی این تغییرات' }}<textarea required maxlength="700" name="feedback">{{ old('feedback') }}</textarea></label>
@if($pending)
<button class="primary" name="decision" value="approve" @disabled($conflict||!$current)>تأیید و اعمال</button>
<button class="btn" name="decision" value="reject">رد پیشنهاد</button>
@else
<button class="btn" name="decision" value="revert">بازگردانی این تغییرات در نسخه جدید</button>
@endif
</form>
@endif
@endif
</article>
@empty<p class="notice">ویرایشی با این شرایط پیدا نشد.</p>@endforelse
{{ $items->links() }}
</div></x-layout>
