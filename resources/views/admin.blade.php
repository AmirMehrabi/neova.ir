<x-layout :title="$tabs[$tab].' · مدیریت نوا'">
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
<div><p class="mb-1 text-sm text-muted">مدیریت نوا</p><h1>{{ $tabs[$tab] }}</h1></div>
<a class="primary" href="/admin/upload"><x-icon name="upload"/> بارگذاری موسیقی</a>
</div>
@if($tab==='overview')
<section aria-labelledby="needs-review" class="mb-7">
<h2 id="needs-review" class="mb-3 text-lg">نیازمند رسیدگی</h2>
<div class="grid gap-3 sm:grid-cols-2">
@foreach($queues as [$link,$title,$count,$icon])
<a href="/admin/{{ $link }}" class="last:sm:col-span-2 flex min-h-20 items-center gap-3 rounded-xl border border-white/10 bg-[#202020] p-4 hover:border-orange-300">
<span class="grid size-10 shrink-0 place-items-center rounded-lg {{ $count?'bg-orange-400/15 text-orange-300':'bg-white/5 text-neutral-300' }}"><x-icon :name="$icon"/></span>
<span class="flex-1 font-medium">{{ $title }}</span>
<strong class="text-xl {{ $count?'text-orange-300':'text-neutral-300' }}">{{ \App\Support\Persian::num($count) }}</strong><x-icon name="chevron-left" class="text-muted"/>
</a>
@endforeach
</div>
</section>
<h2 class="mb-3 text-lg">آمار نوا</h2>
<dl class="mb-7 grid grid-cols-2 gap-3 rounded-xl border border-white/10 bg-[#191919] p-5 sm:grid-cols-4">
@foreach($stats as $name=>$number)<div><dt class="text-sm text-neutral-300">{{ $name }}</dt><dd class="mt-1 text-xl font-bold">{{ \App\Support\Persian::num(number_format($number)) }}</dd></div>@endforeach
</dl>
<div class="mb-3 flex items-center justify-between"><h2 class="text-lg">تازه‌ترین اقدامات</h2><a class="btn" href="/admin/history">همه سوابق</a></div>
@elseif(in_array($tab,['users','tracks','featured','jobs','albums','comments']))
<form class="mb-4 flex flex-wrap items-end gap-3" role="search">
<label class="min-w-40 flex-1">{{ match($tab){'users'=>'نام، شناسه یا ایمیل','comments'=>'متن نظر','albums'=>'نام آلبوم یا هنرمند',default=>'نام آهنگ، هنرمند یا آلبوم'} }}
<input name="q" value="{{ request('q') }}" maxlength="150"></label>
@if($tab==='tracks')
<label>نوع اثر<select name="type"><option value="">همه</option><option value="single" @selected(request('type')==='single')>تک‌آهنگ</option><option value="album" @selected(request('type')==='album')>آهنگ آلبوم</option></select></label>
@if(request('album'))<input type="hidden" name="album" value="{{ request()->integer('album') }}">@endif
@endif
<button class="primary"><x-icon name="search"/> جستجو</button>
@if(request()->query())<a href="/admin/{{ $tab }}" class="btn">حذف فیلترها</a>@endif
</form>
@elseif($tab==='reports')
<nav class="mb-4 flex gap-2"><a class="btn" href="/admin/reports?state=pending">گزارش‌های باز</a><a class="btn" href="/admin/reports">همه گزارش‌ها</a></nav>
@endif
@if($tab!=='overview')<p class="mb-3 text-sm text-muted">{{ \App\Support\Persian::num($items->total()) }} نتیجه</p>@endif
@if($tab==='genres')<form class="box mb-4 flex flex-wrap gap-2" method="post" action="/admin/action">@csrf<label>نام سبک<input name="name" required></label><label>دلیل افزودن<input name="reason" required></label><button class="btn" name="action" value="genre">افزودن سبک</button></form>@endif
@forelse($items as $item)
<article class="mb-3 space-y-2 break-words rounded-xl border border-white/10 bg-[#1b1b1b] p-4">
@php($actions=[])
<span class="text-muted">#{{ $item->id }}</span>
@if($tab==='users')
{{ $item->name }} · {{ $item->username }} · {{ $item->email }}
@if($item->role!=='admin')
@php($actions=[$item->status==='active'?'suspend':'restore',$item->is_verified_artist?'unbadge':'badge'])
@endif
@elseif($tab==='albums')
<div class="flex flex-wrap items-center gap-3">
<div class="min-w-36 flex-1"><h2 class="text-lg">{{ $item->title }}</h2><p class="text-sm text-neutral-300">{{ $item->performer()->name }} · {{ $item->tracks_count }} آهنگ · {{ $item->visibility==='public'?'عمومی':'خصوصی' }}</p></div>
<a class="btn" href="/admin/tracks?album={{ $item->id }}">آهنگ‌های آلبوم <span class="sr-only">{{ $item->title }}</span></a>
<a class="primary" href="/metadata/album/{{ $item->id }}">ویرایش اطلاعات <span class="sr-only">{{ $item->title }}</span></a>
<a class="btn" href="/albums/{{ $item->slug }}">مشاهده</a>
</div>
@elseif(in_array($tab,['tracks','featured','jobs']))
<div class="flex flex-wrap items-center gap-3">
<div class="min-w-40 flex-1"><h2 class="text-lg" dir="auto">{{ $item->title }}</h2>
<p class="text-sm text-neutral-300">{{ $item->artist?->name??$item->user?->name }} · {{ $item->releases->pluck('title')->join('، ') ?: 'تک‌آهنگ' }} · {{ $item->hidden?'پنهان':($item->visibility==='private'?'خصوصی':'عمومی') }}</p>
@if($item->processing_error)<p class="text-orange-300">{{ $item->processing_error }}</p>@endif</div>
<a class="primary" aria-label="ویرایش اطلاعات {{ $item->title }}" href="/metadata/track/{{ $item->id }}">ویرایش اطلاعات</a>
<a class="btn" href="/studio/tracks/{{ $item->slug }}/edit">کاور و همکاران</a>
@if($item->visibility==='public' && !$item->hidden && $item->processing_status==='ready')<a class="btn" href="{{ $item->url() }}">مشاهده</a>@endif
</div>
@php($actions=$tab==='jobs'?['retry']:[$item->hidden?'show':'hide',$featured->contains($item->id)?'unfeature':'feature'])
@elseif($tab==='comments')
{{ $item->user?->name }} · {{ $item->body }}
@php($actions=['remove'])
@elseif(in_array($tab,['reports','overview','history']))
{{ ['user'=>'کاربر','track'=>'آهنگ','comment'=>'نظر','report'=>'گزارش','genre'=>'سبک'][$item->target_type]??'مورد' }} #{{ $item->target_id }} · {{ $item->reason }} · {{ ['pending'=>'در انتظار','resolve'=>'رسیدگی شد','dismiss'=>'رد شد','show'=>'نمایش','hide'=>'پنهان کردن','feature'=>'انتخاب','unfeature'=>'حذف از منتخب','remove'=>'حذف نظر','retry'=>'تلاش مجدد','badge'=>'نشان تأیید','unbadge'=>'حذف نشان','suspend'=>'تعلیق','restore'=>'رفع تعلیق','rename'=>'تغییر نام','genre'=>'سبک جدید','delete'=>'حذف'][$item->action]??'مدیریت' }} · کاربر {{ $item->user_id }} <small x-text="date('{{ $item->created_at }}')"></small>
@if($tab==='reports')
<a class="text-accent" href="/admin/{{ $item->target_type }}s?target={{ $item->target_id }}">بررسی مورد</a>
@if($item->target_type==='track' && $item->action==='pending')
<audio aria-label="پخش آهنگ گزارش‌شده" controls preload="none" class="max-w-full" src="/admin/reports/{{ $item->id }}/stream"></audio>
@endif
@php($actions=$item->action==='pending'?['resolve','dismiss']:[])
@endif
@else
{{ $item->name }}
@php($actions=['rename','delete'])
@endif
@if($actions)
<details class="border-t border-white/10"><summary class="text-sm text-neutral-300">اقدامات مدیریت <span class="sr-only">برای مورد {{ $item->id }}</span></summary>
<form class="mt-3 flex flex-wrap items-center gap-2" method="post" action="/admin/action">@csrf
<input type="hidden" name="id" value="{{ $item->id }}">
@if($tab==='genres')<label>نام جدید<input name="name"></label>@endif
<label class="min-w-40 flex-1">دلیل اقدام<input name="reason" required maxlength="500"></label>
@foreach($actions as $action)
<button name="action" value="{{ $action }}" class="btn">{{ ['badge'=>'نشان تأیید','unbadge'=>'حذف نشان','suspend'=>'تعلیق','restore'=>'رفع تعلیق','hide'=>'پنهان کردن','show'=>'نمایش','feature'=>'انتخاب','unfeature'=>'حذف از منتخب','remove'=>'حذف نظر','retry'=>'پردازش مجدد','resolve'=>'رسیدگی شد','dismiss'=>'رد گزارش','rename'=>'تغییر نام','delete'=>'حذف'][$action] }}</button>
@endforeach</form></details>@endif</article>
@empty<p class="notice">موردی پیدا نشد.</p>@endforelse
@if($tab!=='overview'){{ $items->links() }}@endif</x-layout>
