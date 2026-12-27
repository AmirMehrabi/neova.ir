<x-layout title="مدیریت آثار">
<h1>مدیریت آثار</h1>
<nav class="tabs"><a href="/studio">استودیو</a><a href="/upload">تک‌آهنگ</a><a class="chosen" href="/studio/batch">بارگذاری گروهی</a>@can('admin')<a href="/admin/artists/create">+ هنرمند جدید</a><a href="/admin/tracks">مدیریت آهنگ‌ها</a>@endcan</nav>
<div class="grid items-start gap-6 lg:grid-cols-2">
<section class="space-y-5">
@if($edit||auth()->user()->can('admin'))
<form method="post" enctype="multipart/form-data" action="{{ $edit?'/studio/artists/'.$edit->slug:'/admin/artists' }}" class="box space-y-4">@csrf
<h2>{{ $edit?'ویرایش هنرمند':'افزودن هنرمند' }}</h2>
<label>نام هنرمند<input required name="name" value="{{ old('name',$edit?->name) }}"></label>
@unless($edit)<label>شناسه انگلیسی<input dir="ltr" name="slug" required pattern="[a-z0-9_\-]{3,60}" placeholder="artist-name" value="{{ old('slug') }}"></label>@endunless
@foreach(['english'=>'نام انگلیسی','style'=>'سبک','location'=>'شهر و کشور','website'=>'وب‌سایت یا شبکه اجتماعی'] as $key=>$label)
<label>{{ $label }}<input name="{{ $key }}" value="{{ old($key,$edit?->$key) }}"></label>
@endforeach
<label>زندگی‌نامه<textarea name="bio">{{ $edit?->bio }}</textarea></label>
<label>تصویر هنرمند<input type="file" accept="image/*" name="avatar"></label>
<label>بنر<input type="file" accept="image/*" name="banner"></label>
@can('admin')<label><input type="checkbox" name="verified" value="1" @checked($edit?->is_verified_artist)> نشان تأیید هنرمند</label>@endcan
<button class="primary">ذخیره هنرمند</button></form>
@endif
<div class="box space-y-4"><h2>هنرمندان و مالکیت</h2>
@forelse($artists as $profile)
<details class="border-b border-white/10 py-3"><summary>{{ $profile->name }} · {{ $profile->owners->first()?->name??'مدیریت نوا' }} @if($profile->claims->count()) · درخواست جدید @endif</summary>
<a class="btn" href="{{ $profile->url() }}">صفحه هنرمند</a> <a class="btn" href="/studio/catalog?edit={{ $profile->id }}">ویرایش</a>
@can('admin')
@foreach($profile->claims as $claim)<form method="post" action="/admin/ownership/{{ $profile->slug }}">@csrf<input type="hidden" name="email" value="{{ $claim->email }}">{{ $claim->name }} · {{ $claim->email }} <button name="reject" value="1" class="btn">رد درخواست</button></form>@endforeach
<form class="mt-3 space-y-3" method="post" onsubmit="return confirm('تمام آثار و آلبوم‌های این هنرمند واگذار شوند؟')" action="/admin/ownership/{{ $profile->slug }}">@csrf
<label>ایمیل حساب تأییدشده<input name="email" dir="ltr" type="email" required></label><button class="btn">انتقال مالکیت و همه آثار</button></form>
@endcan</details>
@empty<p>با اولین بارگذاری، نمایه هنری شما ایجاد می‌شود.</p>@endforelse</div>
</section>
<section class="space-y-5">
<div class="box space-y-4"><h2>آلبوم جدید</h2>
<form method="post" action="/playlists" enctype="multipart/form-data" class="space-y-4">@csrf
<input type="hidden" name="type" value="album"><input type="hidden" name="visibility" value="private">
<label>هنرمند<select name="artist_id"><option value="">هنرمند شخصی من</option>@foreach($artists as $profile)<option value="{{ $profile->id }}" @selected($profile->is($edit))>{{ $profile->name }}</option>@endforeach</select></label>
<label>نام آلبوم<input name="title" required></label>
<label>نوع انتشار<select name="format">@foreach(\App\Models\Album::FORMATS as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
<label>ناشر<input name="label"></label><label>تاریخ انتشار<input type="date" name="released_at"></label><label>تصویر جلد<input type="file" name="artwork" accept="image/*"></label>
<button class="primary">ساخت پیش‌نویس</button></form></div>
<div class="box space-y-4"><h2>آلبوم‌ها</h2>
@foreach($albums as $list)<a class="block" href="/albums/{{ $list->slug }}">{{ $list->title }} · {{ $list->performer()->name }} · {{ $list->visibility==='private'?'خصوصی':'عمومی' }}</a>@endforeach{{ $albums->links() }}</div>
@foreach($pending as $credit)
<form class="box" method="post" action="/credits/{{ $artists->find($credit->artist_id)->slug }}/{{ $credit->slug }}">@csrf
<input name="credit" type="hidden" value="{{ $credit->credit }}">
<a href="/tracks/{{ $credit->slug }}">{{ $credit->title }}</a> · {{ $artists->find($credit->artist_id)->name }} · {{ $credit->credit }}
<button class="btn">تأیید همکاری</button><button class="btn" name="reject" value="1">رد</button></form>
@endforeach
</section></div></x-layout>
