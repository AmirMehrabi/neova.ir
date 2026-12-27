@props(['title'=>'کشف موسیقی'])
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}"><title>{{ $title }} | نوا</title>
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body x-data="neova" class="bg-base text-white" @keydown.window="shortcut($event)" data-user="{{ auth()->id() }}" data-verified="{{ auth()->user()?->hasVerifiedEmail()?1:0 }}">
<x-header/>
<div x-cloak x-show="loading" class="fixed inset-x-0 top-[52px] z-50 h-1 animate-pulse bg-accent"></div>
<main id="content" class="mx-auto max-w-[1240px] px-4 pb-44 pt-[78px]">
@if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
@if($errors->any())<div class="notice text-orange-300" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@if(auth()->check()&&!auth()->user()->hasVerifiedEmail()&&!request()->is('verify-email'))
<a href="/verify-email" class="notice block">برای انتشار و تعامل، ایمیل خود را تأیید کن ←</a>
@endif
{{ $slot }}
</main>
<audio id="sound" preload="metadata"></audio>
<x-player/><x-dialog/>
<div x-cloak x-show="toast" x-transition class="fixed bottom-36 left-1/2 z-[80] -translate-x-1/2 rounded bg-white px-5 py-3 text-sm text-black shadow-xl" role="status" x-text="toast"></div>
</body></html>
