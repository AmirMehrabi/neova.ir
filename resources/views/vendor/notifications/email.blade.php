<x-mail::message>
<div dir="rtl" lang="fa" style="text-align:right">
<h1 style="text-align:right">{{ $greeting }}</h1>
@foreach($introLines as $line)
<p style="text-align:right">{{ $line }}</p>
@endforeach
</div>
<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>
<p dir="rtl" style="text-align:right">اگر درخواست از طرف شما نبوده است، این ایمیل را نادیده بگیرید.</p>

نوا
<x-slot:subcopy>
<div dir="rtl">اگر دکمه کار نکرد، این پیوند را در مرورگر باز کنید.</div>

[{{ $actionUrl }}]({{ $actionUrl }})
</x-slot:subcopy>
</x-mail::message>
