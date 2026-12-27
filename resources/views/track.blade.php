<x-layout :title="$track->title">
<x-wave :track="$track" :markers="$comments->pluck('at_ms')->filter(fn($v)=>$v!==null)->values()"/>
<x-actions :track="$track"/>
@auth
<div class="mb-5 flex flex-wrap gap-3">
<a class="btn" href="/metadata/track/{{ $track->id }}">@can('update',$track) ویرایش اطلاعات @else پیشنهاد ویرایش @endcan</a>
<a class="btn" href="/studio/edits">ویرایش‌های من</a>
</div>
@endauth
<div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_320px]">
<section>
<div class="mb-6 flex items-center gap-4"><img class="size-14 rounded-full object-cover" src="{{ $track->performer()->avatar() }}" alt=""><a href="{{ $track->performer()->url() }}">{{ $track->performer()->name }}</a><x-follow :artist="$track->performer()"/></div>
@foreach($track->credits->where('pivot.approved',true) as $person)
<a class="btn" href="{{ $person->url() }}">{{ ['featured'=>'خواننده مهمان','composer'=>'آهنگساز','lyrics'=>'ترانه‌سرا','producer'=>'تهیه‌کننده'][$person->pivot->credit] }} · {{ $person->name }}</a>
@endforeach
@foreach($track->releases()->visible(auth()->user())->get() as $release)
<a class="btn" href="/albums/{{ $release->slug }}">آلبوم · {{ $release->title }}</a>
@endforeach
<p class="whitespace-pre-line break-words">{{ $track->description }}</p>
@foreach($track->tags as $tag)<a class="btn my-3" href="/search?q={{ urlencode($tag->name) }}">#{{ $tag->name }}</a>@endforeach
<h2 class="my-5">نظرات</h2>
@if($track->visibility==='public')
<form method="post" class="box mb-6 space-y-3" action="{{ $track->url() }}/comments" @submit="if(!guard()) $event.preventDefault()">@csrf
<textarea name="body" placeholder="نظرت را بنویس…" required maxlength="1000"></textarea>
<label><input name="at_ms" type="checkbox" :value="current?.id==={{ $track->id }}?Math.min({{ $track->duration_ms }},Math.round(elapsed*1000)):0"> ثبت در زمان فعلی پخش</label>
<button class="primary">ارسال نظر</button></form>
@endif
@foreach($comments as $comment)
<x-comment :comment="$comment" :track="$track"/>
@foreach($comment->replies as $reply)<x-comment :comment="$reply" :track="$track"/>@endforeach
@endforeach
{{ $comments->links() }}</section>
<aside data-list><h2 class="mb-4">آهنگ‌های مشابه</h2>@foreach($similar as $item)<x-row :track="$item"/>@endforeach</aside>
</div></x-layout>
