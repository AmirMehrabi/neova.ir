@props(['artists','likes','history','new'])
<aside class="min-w-0 space-y-9 text-sm">
<section x-data="{expanded:true}">
<button class="mb-4 flex w-full justify-between border-b border-white/10 pb-2 font-bold" @click="expanded=!expanded" :aria-expanded="expanded">ابزارهای هنرمندان<x-icon name="chevron-down" class="size-4 text-muted"/></button>
<div x-show="expanded">
<div class="grid grid-cols-4 gap-1.5">
@foreach(['بارگذاری'=>['upload','/upload'],'آهنگ‌ها'=>['audio-lines','/studio/tracks'],'آمار'=>['sliders-vertical','/studio/stats'],'نمایه'=>['user','/settings']] as $label=>[$icon,$url])
<a href="{{ $url }}" class="relative flex h-[85px] flex-col items-center justify-center gap-2 rounded-lg border border-white/20 text-xs hover:bg-panel"><x-icon :name="$icon" class="size-7"/>{{ $label }}</a>
@endforeach</div>
<a class="mt-3 flex w-full items-center gap-3 rounded-sm bg-[#352d60] px-4 py-3 text-xs hover:bg-violet-900" href="/studio"><x-icon name="circle-plus" class="fill-violet-400 text-indigo-950"/>ورود به استودیوی هنرمندان نوا</a>
</div></section>
@if($artists->count())
<section x-data="{offset:0}">
<div class="mb-5 flex items-center justify-between"><b>هنرمندان پیشنهادی</b>@if($artists->count()>3)<button @click="offset=(offset+3)%{{ $artists->count() }}" class="flex items-center gap-1 text-xs text-muted"><x-icon name="refresh-cw" class="size-3"/>تازه‌سازی</button>@endif</div>
@foreach($artists as $artist)
<div x-show="({{ $loop->index+$artists->count() }}-offset)%{{ $artists->count() }} < 3" class="mb-4 flex items-center gap-3">
<a href="{{ $artist->url() }}"><img class="size-12 rounded-full object-cover" src="{{ $artist->avatar() }}" alt="{{ $artist->name }}"></a>
<div class="min-w-0 flex-1"><a href="{{ $artist->url() }}" class="flex items-center gap-1 font-bold"><span class="truncate">{{ $artist->name }}</span>@if($artist->is_verified_artist)<x-icon name="badge-check" class="size-4 fill-blue-500"/>@endif</a>
<div class="mt-1 flex items-center gap-1 text-xs text-muted"><x-icon name="user" class="size-3.5 fill-current"/>{{ \App\Support\Persian::num($artist->followers_count) }}<x-icon name="audio-lines" class="ms-1 size-4"/>{{ \App\Support\Persian::num($artist->tracks_count) }}</div></div>
<x-follow :artist="$artist"/></div>
@endforeach</section>@endif
@foreach([[$likes,'پسندیده‌ها','/library/likes'],[$history,'تاریخچه پخش','/library/history'],[$new,'تازه‌ها','/search?type=tracks']] as [$items,$label,$url])
@if(count($items))<section data-list><div class="mb-4 flex justify-between"><b>{{ $label }}</b><a href="{{ $url }}" class="text-xs text-muted">مشاهده همه</a></div>
@foreach($items->take(3) as $track)<x-row :track="$track"/>@endforeach</section>@endif
@endforeach
<footer class="border-t border-white/10 pt-4 text-xs text-muted"><a href="/terms">شرایط استفاده و حریم خصوصی</a> · نوا · فارسی</footer></aside>
