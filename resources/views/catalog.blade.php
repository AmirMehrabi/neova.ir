<x-layout title="مدیریت آثار">
@if(request()->is('admin/artists','admin/ownership'))
<h1>{{ request()->is('admin/ownership')?'درخواست‌های مالکیت':'هنرمندان' }}</h1>
<form class="mb-5 flex flex-wrap items-end gap-3" role="search">
<label class="min-w-40 flex-1">نام یا شناسه هنرمند<input name="q" value="{{ request('q') }}"></label>
<button class="primary">جستجو</button>
<a class="btn" href="/admin/artists/create">+ هنرمند جدید</a>
</form>
<div class="box space-y-4"><h2>نتایج جستجو</h2>
<x-artist-management :artists="$artists"/></div>

{{ $artists->links() }}
@else
@if(request()->is('admin/artists/create'))<h1>{{ $edit?'ویرایش هنرمند':'هنرمند جدید' }}</h1>
@else
<h1>مدیریت آثار</h1>
<nav class="tabs"><a href="/studio">استودیو</a><a href="/upload">تک‌آهنگ</a><a class="chosen" href="/studio/batch">بارگذاری گروهی</a>@can('admin')<a href="/admin/artists/create">+ هنرمند جدید</a><a href="/admin/tracks">مدیریت آهنگ‌ها</a>@endcan</nav>
@endif
<div @class(['grid items-start gap-6 lg:grid-cols-2'=>!request()->is('admin/artists/create')])>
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
@unless(request()->is('admin/artists/create'))
<div class="box space-y-4"><h2>هنرمندان و مالکیت</h2>
<x-artist-management :artists="$artists"/></div>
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
@endunless
</section></div>@endif
</x-layout>
