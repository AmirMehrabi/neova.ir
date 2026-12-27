<x-layout title="مدیریت نوا"><h1>مدیریت نوا</h1>
<div class="flex flex-wrap gap-4">@foreach($stats as $name=>$n)<b>{{ $name }} · {{ \App\Support\Persian::num($n) }}</b>@endforeach</div>
<nav class="tabs"><a href="/admin/submissions">بررسی مشارکت‌ها</a><a href="/admin/artists">هنرمندان و مالکیت</a><a href="/admin/albums">آلبوم‌ها</a><a href="/admin/upload">بارگذاری گروهی</a>@foreach($tabs as $k=>$label)<a class="{{ $k===$tab?'chosen':'' }}" href="/admin/{{ $k }}">{{ $label }}</a>@endforeach</nav>
@if($tab==='users')<form class="mb-4 flex gap-2"><input class="flex-1 rounded bg-panel px-4" name="q" placeholder="نام یا ایمیل"><button class="btn">جستجو</button></form>@endif
@if($tab==='genres')<form class="box mb-4 flex flex-wrap gap-2" method="post" action="/admin/action">@csrf<input name="name" required placeholder="نام سبک"><input name="reason" required placeholder="دلیل"><button class="btn" name="action" value="genre">افزودن سبک</button></form>@endif
@forelse($items as $item)
<article class="box mb-3 break-words">
@php($actions=[])
<span class="text-muted">#{{ $item->id }}</span>
@if($tab==='users')
{{ $item->name }} · {{ $item->username }} · {{ $item->email }}
@if($item->role!=='admin')
@php($actions=[$item->status==='active'?'suspend':'restore',$item->is_verified_artist?'unbadge':'badge'])
@endif
@elseif(in_array($tab,['tracks','featured','jobs']))
<a class="btn" href="/studio/tracks/{{ $item->slug }}/edit">ویرایش</a> {{ $item->title }} · {{ $item->artist?->name??$item->user?->name }} · {{ $item->processing_error }}
@if($item->visibility==='public' && !$item->hidden && $item->processing_status==='ready')<a class="text-accent" href="{{ $item->url() }}">مشاهده</a>@endif
@php($actions=$tab==='jobs'?['retry']:[$item->hidden?'show':'hide',$featured->contains($item->id)?'unfeature':'feature'])
@elseif($tab==='comments')
{{ $item->user?->name }} · {{ $item->body }}
@php($actions=['remove'])
@elseif($tab==='reports'||$tab==='overview')
{{ ['user'=>'کاربر','track'=>'آهنگ','comment'=>'نظر','report'=>'گزارش','genre'=>'سبک'][$item->target_type]??'مورد' }} #{{ $item->target_id }} · {{ $item->reason }} · {{ ['pending'=>'در انتظار','resolve'=>'رسیدگی شد','dismiss'=>'رد شد','show'=>'نمایش','hide'=>'پنهان کردن','feature'=>'انتخاب','unfeature'=>'حذف از منتخب','remove'=>'حذف نظر','retry'=>'تلاش مجدد','badge'=>'نشان تأیید','unbadge'=>'حذف نشان','suspend'=>'تعلیق','restore'=>'رفع تعلیق','rename'=>'تغییر نام','genre'=>'سبک جدید','delete'=>'حذف'][$item->action]??'مدیریت' }} · کاربر {{ $item->user_id }} <small x-text="date('{{ $item->created_at }}')"></small>
@if($tab==='reports')
<a class="text-accent" href="/admin/{{ $item->target_type }}s?target={{ $item->target_id }}">بررسی مورد</a>
@if($item->target_type==='track' && $item->action==='pending')
<audio controls preload="none" class="max-w-full" src="/admin/reports/{{ $item->id }}/stream"></audio>
@endif
@php($actions=$item->action==='pending'?['resolve','dismiss']:[])
@endif
@else
{{ $item->name }}
@php($actions=['rename','delete'])
@endif
@if($actions)
<form class="mt-3 flex flex-wrap items-center gap-2" method="post" action="/admin/action">@csrf
<input type="hidden" name="id" value="{{ $item->id }}">
@if($tab==='genres')<input name="name" placeholder="نام جدید">@endif
<label class="min-w-0 flex-1"><input name="reason" placeholder="دلیل اقدام" required maxlength="500"></label>
@foreach($actions as $action)
<button name="action" value="{{ $action }}" class="btn">{{ ['badge'=>'نشان تأیید','unbadge'=>'حذف نشان','suspend'=>'تعلیق','restore'=>'رفع تعلیق','hide'=>'پنهان کردن','show'=>'نمایش','feature'=>'انتخاب','unfeature'=>'حذف از منتخب','remove'=>'حذف نظر','retry'=>'پردازش مجدد','resolve'=>'رسیدگی شد','dismiss'=>'رد گزارش','rename'=>'تغییر نام','delete'=>'حذف'][$action] }}</button>
@endforeach</form>@endif</article>
@empty<p class="notice">موردی پیدا نشد.</p>@endforelse
{{ $items->links() }}</x-layout>
