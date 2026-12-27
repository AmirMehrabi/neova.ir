<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        app()->setLocale('fa');
        Gate::define('admin', fn ($u) => $u->role === 'admin' && $u->hasVerifiedEmail() && $u->status === 'active');
        VerifyEmail::toMailUsing(fn ($u, $url) => (new MailMessage)->subject('تأیید حساب نوا')->greeting('سلام '.$u->name)->line('برای انتشار موسیقی و تعامل با دیگران ایمیلت را تأیید کن.')->action('تأیید ایمیل', $url)->salutation('نوا'));
        ResetPassword::toMailUsing(fn ($u, $token) => (new MailMessage)->subject('بازیابی رمز نوا')->greeting('سلام')->line('این پیوند تا یک ساعت اعتبار دارد.')->action('تغییر رمز عبور', route('password.reset', ['token' => $token, 'email' => $u->email]))->salutation('نوا'));
    }
}
