@php
$groups=[
'مدیریت'=>[''=>'نمای کلی','revisions'=>'پیشنهادهای ویرایش','submissions'=>'مشارکت‌ها','reports'=>'گزارش‌ها','ownership'=>'درخواست‌های مالکیت'],
'آرشیو موسیقی'=>['tracks'=>'آهنگ‌ها','albums'=>'آلبوم‌ها','artists'=>'هنرمندان','genres'=>'سبک‌ها','featured'=>'منتخب نوا','jobs'=>'پردازش ناموفق'],
'جامعه'=>['users'=>'کاربران','comments'=>'نظرات','history'=>'سوابق مدیریت'],
];
@endphp
<nav aria-label="مدیریت نوا" class="rounded-xl border border-white/10 bg-[#191919] p-3 lg:top-16 [@media(min-height:980px)]:lg:sticky" x-data="{expanded:false}">
<button class="flex min-h-11 w-full items-center justify-between px-2 font-bold lg:hidden" aria-controls="admin-links" :aria-expanded="expanded" @click="expanded=!expanded">بخش‌های مدیریت<x-icon name="chevron-down"/></button>
<div id="admin-links" class="lg:block" :class="expanded?'block':'hidden'">
@foreach($groups as $title=>$links)
<h2 class="px-3 pb-2 pt-4 text-xs font-medium text-neutral-400">{{ $title }}</h2>
@foreach($links as $key=>$label)
@php($selected=(request()->segment(2)??'')===$key)
<a href="/admin{{ $key?'/'.$key:'' }}" @if($selected) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm {{ $selected?'bg-accent/15 font-bold text-orange-300':'text-neutral-200 hover:bg-white/5' }}">
<span class="size-1.5 rounded-full {{ $selected?'bg-orange-400':'bg-neutral-600' }}" aria-hidden="true"></span>{{ $label }}</a>
@endforeach
@endforeach
</div>
</nav>
