@php($label=['login'=>'ورود به حساب کاربری','register'=>'ساخت حساب کاربری','forgot-password'=>'فراموشی رمز عبور','reset-password'=>'تعیین رمز عبور جدید','verify-email'=>'تأیید ایمیل'][$form])
<x-layout :title="$label">
<form class="box mx-auto mt-10 max-w-md space-y-5" method="post" action="/{{ $form }}">@csrf
<input type="hidden" name="next" value="{{ old('next',request('next')) }}">
<h1>{{ $label }}</h1>
@if($form==='verify-email')
<p>پیوند تأیید را به {{ auth()->user()->email }} فرستادیم. برای تکمیل ثبت‌نام، پیوند را در همین مرورگر باز کن.</p>
<button class="primary">ارسال دوبارهٔ ایمیل</button>
@else
@if($form==='register')
<label>نام نمایشی<input name="name" required value="{{ old('name') }}"></label>
<label>نام کاربری<input dir="ltr" name="username" required pattern="[a-z0-9_\-]{3,30}" value="{{ old('username') }}"></label>
@endif
@if($form==='reset-password')<input type="hidden" name="token" value="{{ request()->route('token') }}">@endif
@if($form==='login')
<label>ایمیل یا نام کاربری<input dir="ltr" name="login" required value="{{ old('login') }}" autocomplete="username"></label>
@else
<label>ایمیل<input type="email" name="email" required dir="ltr" value="{{ old('email',request('email')) }}"></label>
@endif
@if($form!=='forgot-password')
<label>رمز عبور<input type="password" dir="ltr" name="password" required autocomplete="{{ $form==='login'?'current-password':'new-password' }}"></label>
@if($form!=='login')<label>تکرار رمز عبور<input type="password" name="password_confirmation" dir="ltr" required></label>@endif
@endif
@if($form==='register')<label><input type="checkbox" name="terms" required> <a class="text-accent" href="/terms" target="_blank">شرایط استفاده</a> را می‌پذیرم.</label>@endif
@if($form==='login')<label><input type="checkbox" name="remember"> مرا به خاطر بسپار</label><a href="/forgot-password" class="block text-muted">رمز عبور را فراموش کرده‌ام</a>@endif
<button class="primary w-full">{{ $form==='forgot-password'?'ارسال پیوند بازیابی':$label }}</button>
<a class="block text-center text-sm" href="{{ $form==='login'?'/register':'/login' }}?next={{ urlencode((string) request('next')) }}">{{ $form==='login'?'ساخت حساب کاربری':'ورود به حساب' }}</a>
@endif
</form></x-layout>
