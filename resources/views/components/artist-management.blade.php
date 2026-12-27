@props(['artists'])
@forelse($artists as $profile)
<details @if(request()->is('admin/ownership')) open @endif class="border-b border-white/10 py-3"><summary>{{ $profile->name }} · {{ $profile->owners->first()?->name??'مدیریت نوا' }} @if($profile->claims->count()) · درخواست جدید @endif</summary>
<a class="btn" href="{{ $profile->url() }}">صفحه هنرمند</a> <a class="btn" href="{{ request()->is('admin/*')?'/admin/artists/create':'/studio/catalog' }}?edit={{ $profile->id }}">ویرایش</a>
@can('admin')
@foreach($profile->claims as $claim)<form method="post" action="/admin/ownership/{{ $profile->slug }}">@csrf<input type="hidden" name="email" value="{{ $claim->email }}">{{ $claim->name }} · {{ $claim->email }} <button class="btn" onclick="return confirm('مالکیت همه آثار این هنرمند منتقل شود؟')">تأیید و انتقال</button> <button name="reject"  value="1" class="btn">رد درخواست</button></form>@endforeach
<form class="mt-3 space-y-3" method="post" onsubmit="return confirm('تمام آثار و آلبوم‌های این هنرمند واگذار شوند؟')" action="/admin/ownership/{{ $profile->slug }}">@csrf
<label>ایمیل حساب تأییدشده<input name="email" dir="ltr" type="email" required></label><button class="btn">انتقال مالکیت و همه آثار</button></form>
@endcan</details>
@empty<p>موردی پیدا نشد.</p>@endforelse
