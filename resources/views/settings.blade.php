<x-layout title="تنظیمات">
@php($u=auth()->user())
<form class="box mx-auto max-w-xl space-y-4" method="post" enctype="multipart/form-data" action="/settings">@csrf @method('PATCH')
<h1>تنظیمات حساب</h1>
@foreach(['name'=>'نام نمایشی','username'=>'نام کاربری','email'=>'ایمیل','location'=>'شهر','website'=>'وب‌سایت'] as $field=>$label)
<label>{{ $label }}<input name="{{ $field }}" value="{{ old($field,$u->$field) }}" dir="auto"></label>
@endforeach
<label>دربارهٔ من<textarea name="bio">{{ old('bio',$u->bio) }}</textarea></label>
<label>تصویر نمایه<input type="file" accept="image/*" name="avatar"></label><label>تصویر سربرگ<input type="file" accept="image/*" name="banner"></label>
<label>رمز فعلی برای تغییر ایمیل یا رمز<input name="current_password" type="password"></label>
<label>رمز جدید<input name="password" type="password"></label>
<label>تکرار رمز جدید<input name="password_confirmation" type="password"></label>
<button class="primary">ذخیرهٔ تغییرات</button></form>
<details class="box mx-auto mt-6 max-w-xl"><summary>حذف حساب</summary>
<form method="post" action="/settings" @submit="if(!confirm('حساب و محتوای شما حذف شود؟'))$event.preventDefault();else forget()">@csrf @method('DELETE')
<label>رمز فعلی<input type="password" name="password" required></label><button class="mt-4 text-red-400">حذف حساب</button></form></details>
</x-layout>
