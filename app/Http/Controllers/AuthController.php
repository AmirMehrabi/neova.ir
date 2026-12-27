<?php

namespace App\Http\Controllers;

use App\Models\Track;
use App\Models\User;
use App\Support\Media;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private function intended(Request $r): void
    {
        $path = $r->input('next');
        if (is_string($path) && preg_match('~^/(?:tracks/|playlists/|@|genres/|library|search|feed|upload|studio)[a-zA-Z0-9_/.?%=&@-]*$~D', $path)) {
            $r->session()->put('url.intended', $path);
        }
    }

    private function fields(?User $u = null): array
    {
        return ['name' => 'required|string|max:80', 'username' => ['required', 'regex:/^[a-z0-9_-]{3,30}$/D', Rule::unique('users')->ignore($u)], 'email' => ['required', 'email', 'max:200', Rule::unique('users')->ignore($u)]];
    }

    public function register(Request $r): RedirectResponse
    {
        $r->merge(['email' => strtolower((string) $r->email)]);
        $data = $r->validate($this->fields() + ['password' => 'required|string|min:8|max:72|confirmed', 'terms' => 'accepted']);
        unset($data['terms']);
        $u = User::create($data);
        $this->intended($r);
        Auth::login($u);
        $r->session()->regenerate();
        event(new Registered($u));

        return redirect('/verify-email');
    }

    public function login(Request $r): RedirectResponse
    {
        $r->validate(['login' => 'required|string|max:200', 'password' => 'required|string']);
        if (! Auth::attempt([str_contains($r->login, '@') ? 'email' : 'username' => strtolower($r->login), 'password' => $r->password, 'status' => 'active'], $r->boolean('remember'))) {
            throw ValidationException::withMessages(['login' => 'نام کاربری یا رمز عبور درست نیست یا حساب غیرفعال است.']);
        }
        $this->intended($r);
        $r->session()->regenerate();

        return redirect()->intended('/');
    }

    public function logout(Request $r): RedirectResponse
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    public function verify(EmailVerificationRequest $r): RedirectResponse
    {
        $r->fulfill();

        return redirect()->intended('/')->with('status', 'ایمیل تأیید شد.');
    }

    public function resend(Request $r): RedirectResponse
    {
        if (! $r->user()->hasVerifiedEmail()) {
            $r->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', 'پیوند تأیید ارسال شد.');
    }

    public function forgot(Request $r): RedirectResponse
    {
        $r->validate(['email' => 'required|email']);
        Password::sendResetLink(['email' => strtolower($r->email), 'status' => 'active']);

        return back()->with('status', 'اگر حسابی با این ایمیل وجود داشته باشد، پیوند بازیابی ارسال خواهد شد.');
    }

    private function revoke(User $u): void
    {
        DB::table('sessions')->where('user_id', $u->id)->delete();
        $u->setRememberToken(str()->random(60));
        $u->save();
    }

    public function reset(Request $r): RedirectResponse
    {
        $data = $r->validate(['email' => 'required|email', 'token' => 'required|string', 'password' => 'required|string|confirmed|min:8|max:72', 'password_confirmation' => 'required']);
        $data['email'] = strtolower($data['email']);
        $result = Password::reset($data, function (User $u, string $password) {
            $u->password = $password;
            $this->revoke($u);
            event(new PasswordReset($u));
        });

        return $result === Password::PASSWORD_RESET ? redirect('/login')->with('status', 'رمز عبور تغییر کرد.') : back()->withErrors(['email' => 'پیوند بازیابی معتبر نیست.']);
    }

    public function update(Request $r): RedirectResponse
    {
        $u = $r->user();
        Gate::authorize('update', $u);
        $r->merge(['email' => strtolower((string) $r->email)]);
        $changed = $u->email !== $r->email;
        $sensitive = $changed || $r->filled('password');
        $data = $r->validate($this->fields($u) + ['bio' => 'nullable|string|max:1500', 'location' => 'nullable|string|max:100', 'website' => 'nullable|url:http,https|max:250', 'password' => 'nullable|string|min:8|max:72|confirmed', 'current_password' => $sensitive ? 'required|current_password' : 'nullable', 'avatar' => Media::imageRules(), 'banner' => Media::imageRules()]);
        if ($changed) {
            Password::deleteToken($u);
        }
        $u->fill($r->only('name', 'username', 'email', 'location', 'bio', 'website'));
        foreach (['avatar', 'banner'] as $key) {
            if ($r->hasFile($key)) {
                $u->{$key.'_path'} = Media::image($r->file($key));
            }
        }
        if ($changed) {
            $u->email_verified_at = null;
        }
        if ($r->filled('password')) {
            $u->password = $data['password'];
        }
        if ($sensitive) {
            Password::deleteToken($u);
            $this->revoke($u);
            $r->session()->regenerate();
        }
        $u->save();
        if ($changed) {
            $u->sendEmailVerificationNotification();

            return redirect('/verify-email');
        }

        return back()->with('status', 'تغییرات ذخیره شد.');
    }

    public function destroy(Request $r): RedirectResponse
    {
        $r->validate(['password' => 'required|current_password']);
        $u = $r->user();
        $this->revoke($u);
        DB::transaction(function () use ($u) {
            $u->tracks()->delete();
            $u->playlists()->delete();
            $u->delete();
        });
        Track::invalidate();

        return $this->logout($r);
    }
}
