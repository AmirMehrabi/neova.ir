<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_admin_can_login_and_seed_again_without_password_reset(): void
    {
        $password = fake()->password(16, 20);
        putenv('NEOVA_ADMIN_EMAIL=owner@example.test');
        putenv('NEOVA_ADMIN_NAME=مدیر');
        putenv('NEOVA_ADMIN_HASH='.bcrypt($password));
        try {
            $this->seed(DatabaseSeeder::class);
            putenv('NEOVA_ADMIN_HASH');
            $this->seed(DatabaseSeeder::class);
            $this->assertDatabaseCount('users', 1);
            $this->assertDatabaseCount('tracks', 0);
            $this->post('/login', ['login' => 'owner@example.test', 'password' => $password])->assertRedirect('/');
            $this->get('/admin')->assertOk();
            $this->get('/upload')->assertOk();
            $this->get('/library/playlists')->assertOk();
        } finally {
            foreach (['EMAIL', 'NAME', 'HASH'] as $key) {
                putenv('NEOVA_ADMIN_'.$key);
            }
        }
    }

    public function test_localized_mail_contains_working_routes(): void
    {
        $user = User::factory()->unverified()->create();
        $verification = (new VerifyEmail)->toMail($user);
        $reset = (new ResetPassword('example'))->toMail($user);
        foreach ([$verification, $reset] as $message) {
            $html = (string) $message->render();
            $this->assertStringContainsString('dir="rtl"', $html);
            $this->assertStringContainsString(e($message->actionUrl), $html);
        }
        $this->get($reset->actionUrl)->assertOk()->assertSee('example');
        $this->actingAs($user)->get($verification->actionUrl)->assertRedirect('/');
    }

    public function test_development_seed_can_run_twice_without_replacing_members(): void
    {
        $disk = Storage::fake('local');
        $member = User::factory()->create();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
        $files = $disk->allFiles();
        $this->seed(DemoSeeder::class);
        $this->assertSame($files, $disk->allFiles());
        $this->assertSame($member->email, $member->fresh()->email);
        foreach (['users' => 22, 'genres' => 12, 'tracks' => 12, 'playlists' => 9, 'plays' => 570, 'comments' => 60, 'likes' => 120, 'reposts' => 40, 'follows' => 60, 'featured_tracks' => 6] as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
    }

    public function test_registration_verification_and_login(): void
    {
        $this->withoutExceptionHandling();
        Notification::fake();
        $data = ['name' => 'رها', 'email' => 'a@example.org', 'username' => 'neova', 'password' => 'a-secure-pass', 'password_confirmation' => 'a-secure-pass', 'terms' => 1];
        $this->post('/register', $data)->assertRedirect('/verify-email');
        $u = User::firstOrFail();
        $this->assertFalse($u->hasVerifiedEmail());
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $u->id, 'hash' => sha1($u->email)]))->assertRedirect('/');
        $this->assertTrue($u->fresh()->hasVerifiedEmail());
        $this->post('/logout');
        $this->assertGuest();
        $this->post('/login', ['login' => 'neova', 'password' => $data['password']])->assertRedirect('/');
        $this->assertAuthenticatedAs($u);
    }
}
