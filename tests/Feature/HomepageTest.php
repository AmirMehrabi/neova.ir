<?php

namespace Tests\Feature;

use App\Jobs\ProcessTrack;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Report;
use App\Models\Track;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    private User $artist;

    private User $fan;

    private Track $t;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->artist = User::factory()->create(['name' => 'آرمان', 'username' => 'arma']);
        $this->fan = User::factory()->create();
        $g = Genre::create(['name' => 'سنتی']);
        $this->t = $this->artist->tracks()->create(['genre_id' => $g->id, 'title' => 'آهنگ یک۲', 'published_at' => now(), 'visibility' => 'public', 'processing_status' => 'ready', 'duration_ms' => 60000, 'stream_audio_path' => 'one.mp3']);
        Storage::disk('local')->put('one.mp3', '0123456789');
    }

    public function test_discovery_uses_public_database_content_and_persian_search(): void
    {
        $this->get('/')->assertOk()->assertSee('lang="fa" dir="rtl"', false)->assertSeeText($this->t->title);
        $this->get('/')->assertOk();
        foreach (['آهنگ يك۲', 'آهنگ‌یک2', 'آرمان', 'سنتي'] as $q) {
            $this->getJson('/search/suggestions?q='.urlencode($q))->assertOk()->assertJsonFragment(['url' => $this->t->url()]);
        }
        $this->t->update(['visibility' => 'private']);
        $this->get('/')->assertDontSeeText($this->t->title);
        $this->getJson('/search/suggestions?q='.urlencode('آهنگ'))->assertExactJson([]);
    }

    public function test_guests_and_members_can_navigate_their_pages(): void
    {
        foreach (['/', '/terms', '/login', '/forgot-password', '/register', '/search', '/@arma', '/@arma/tracks', '/genres/'.$this->t->genre->slug, $this->t->url()] as $path) {
            $this->get($path)->assertOk();
        }
        $this->get('/upload')->assertRedirect('/login');
        $this->actingAs($this->fan)->putJson('/users/'.$this->artist->id.'/follow')->assertOk();
        $this->get('/feed')->assertOk()->assertSeeText($this->t->title);
        foreach (['/', '/me', '/settings', '/notifications', '/notifications/recent', '/library', '/library/likes', '/library/playlists', '/library/history', '/upload', '/studio', '/studio/tracks', '/studio/stats'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->actingAs($this->artist)->get('/studio/tracks/'.$this->t->slug.'/edit')->assertOk();
        $this->get('/studio/tracks')->assertOk();
        $this->actingAs(User::factory()->unverified()->create())->get('/upload')->assertRedirect('/verify-email');
        $this->putJson($this->t->url().'/like')->assertForbidden();
    }

    public function test_private_stream_requires_ownership_and_supports_ranges(): void
    {
        $url = $this->t->url().'/stream';
        $this->t->update(['visibility' => 'private']);
        $this->get($url)->assertForbidden();
        $this->actingAs($this->fan)->get($url)->assertForbidden();
        $this->actingAs($this->artist)->get($url, ['Range' => 'bytes=1-3'])->assertStatus(206)->assertHeader('Content-Range', 'bytes 1-3/10');
        $this->t->update(['hidden' => true]);
        $this->get($url)->assertForbidden();
    }

    public static function uploadFormats(): array
    {
        return [['wav'], ['mp3'], ['ogg'], ['flac'], ['m4a']];
    }

    #[DataProvider('uploadFormats')]
    public function test_upload_processing_preview_and_edit(string $extension): void
    {
        Queue::fake();
        $path = Storage::disk('local')->path('upload.'.$extension);
        (new Process(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'anoisesrc=duration=1:amplitude=0.01', $path]))->mustRun();
        $data = ['title' => 'جدید', 'genre_id' => $this->t->genre_id, 'visibility' => 'public', 'rights' => 'on', 'tags' => 'رپ،شب'];
        $this->actingAs($this->artist)->postJson('/tracks', $data)->assertUnprocessable();
        $this->postJson('/tracks', $data + ['audio' => new UploadedFile($path, 'file.'.$extension, null, null, true), 'artwork' => UploadedFile::fake()->image('cover.jpg')])->assertCreated();
        Queue::assertPushed(ProcessTrack::class);
        $t = Track::latest('id')->first();
        $this->assertSame(2, $t->tags()->count());
        $this->get($t->url().'/stream')->assertForbidden();
        (new ProcessTrack($t->id))->handle();
        $t->refresh();
        $this->assertGreaterThan(900, $t->duration_ms);
        $this->get($t->url().'/stream')->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
        $this->get($t->url().'/waveform')->assertOk();
        $this->get($t->cover(true))->assertOk();
        $this->actingAs($this->fan)->patchJson($t->url(), $data)->assertForbidden();
        $this->deleteJson($t->url())->assertForbidden();
        $this->actingAs($this->artist)->patchJson($t->url(), array_merge($data, ['visibility' => 'private']))->assertOk();
        $this->assertSame('private', $t->fresh()->visibility);
        $this->actingAs($this->fan)->get($t->cover(true))->assertNotFound();
        $this->actingAs($this->artist)->get($t->cover(true))->assertOk();
        $this->delete($t->url())->assertRedirect();
        $this->assertSoftDeleted($t);
    }

    public function test_bad_recording_is_not_published(): void
    {
        $this->t->update(['processing_status' => 'pending', 'original_audio_path' => 'one.mp3']);
        $job = new ProcessTrack($this->t->id);
        try {
            $job->handle();
            $this->fail('Invalid audio accepted');
        } catch (\RuntimeException $e) {
            $job->failed($e);
        }
        $this->assertSame('failed', $this->t->fresh()->processing_status);
        $this->get($this->t->url())->assertForbidden();
    }

    public function test_reactions_comments_replies_and_alerts(): void
    {
        $this->actingAs($this->fan);
        $url = $this->t->url();
        $this->putJson('/users/'.$this->fan->id.'/follow')->assertUnprocessable();
        foreach ([$url.'/like', $url.'/repost', '/users/'.$this->artist->id.'/follow'] as $path) {
            $this->putJson($path)->assertOk()->assertJsonPath('count', 1);
            $this->putJson($path)->assertOk()->assertJsonPath('count', 1);
        }
        $this->postJson($url.'/comments', ['body' => 'خوب', 'at_ms' => 60001])->assertUnprocessable();
        $a = $this->postJson($url.'/comments', ['body' => 'خوب', 'at_ms' => 500])->assertCreated()->json('id');
        $b = $this->postJson($url.'/comments', ['body' => 'پاسخ', 'parent_id' => $a])->assertCreated()->json('id');
        $this->postJson($url.'/comments', ['body' => 'پاسخ', 'parent_id' => $b])->assertNotFound();
        $this->patchJson('/comments/'.$a, ['body' => 'عالی'])->assertOk();
        $this->get($url)->assertSeeText('عالی');
        $this->actingAs($this->artist)->getJson('/notifications/recent')->assertJsonPath('unread', 5);
        $this->patchJson('/notifications/read')->assertOk();
        $this->assertSame(0, $this->artist->unreadNotifications()->count());
        $this->patchJson('/comments/'.$a, ['body' => 'تغییر'])->assertForbidden();
        $this->deleteJson('/comments/'.$a)->assertOk();
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_private_collections_album_ownership_and_ordering(): void
    {
        $this->actingAs($this->fan);
        $data = ['title' => 'منتخب', 'visibility' => 'private'];
        $this->postJson('/playlists', $data + ['type' => 'album', 'track_id' => $this->t->id])->assertForbidden();
        $url = $this->postJson('/playlists', $data + ['type' => 'playlist', 'track_id' => $this->t->id])->assertCreated()->json('url');
        $other = $this->t->replicate(['slug']);
        $other->save();
        $this->putJson($url.'/tracks/'.$other->slug)->assertOk();
        $this->patchJson($url.'/order', ['ids' => [$other->id]])->assertUnprocessable();
        $this->patchJson($url.'/order', ['ids' => [$other->id, $this->t->id]])->assertOk();
        $this->assertSame($other->id, Playlist::first()->tracks()->first()->id);
        $this->get($url)->assertOk();
        $this->get('/library')->assertOk();
        $this->actingAs($this->artist)->get($url)->assertForbidden();
        $this->deleteJson($url)->assertForbidden();
    }

    public function test_plays_and_resume_position_are_persistent(): void
    {
        $this->actingAs($this->fan);
        $url = $this->t->url();
        $key = (string) str()->uuid();
        $send = fn ($ms, $id) => $this->postJson($url.'/plays', ['session_key' => $id, 'listened_ms' => $ms]);
        $send(29000, $key)->assertUnprocessable();
        $send(30000, $key)->assertJsonPath('counted', true);
        $send(30000, (string) str()->uuid())->assertJsonPath('counted', false);
        $this->travel(31)->minutes();
        $send(30000, $key)->assertJsonPath('counted', false);
        $this->t->update(['duration_ms' => 10000]);
        $send(8000, (string) str()->uuid())->assertJsonPath('counted', true);
        $this->putJson($url.'/progress', ['position' => 5000])->assertOk();
        $this->get('/me')->assertOk();
        $this->get('/library/history')->assertSeeText($this->t->title);
        $this->delete('/library/history/'.$this->t->slug)->assertRedirect();
        $this->assertDatabaseCount('listening_histories', 0);
        $this->actingAs($this->artist)->get('/studio/stats')->assertOk();
    }

    public function test_reports_moderation_and_suspension(): void
    {
        $this->actingAs($this->fan)->postJson('/reports', ['target_type' => 'track', 'target_id' => $this->t->id, 'reason' => 'spam'])->assertCreated();
        $preview = '/admin/reports/'.Report::first()->id.'/stream';
        $this->get($preview)->assertForbidden();
        $this->get('/admin')->assertForbidden();
        $this->postJson('/admin/action')->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        foreach (['overview', 'users', 'reports', 'tracks', 'comments', 'featured', 'genres', 'jobs'] as $tab) {
            $this->get('/admin/'.$tab)->assertOk();
        }
        $act = fn ($action, $id) => $this->post('/admin/action', compact('action', 'id') + ['reason' => 'بررسی'])->assertRedirect();
        $act('hide', $this->t->id);
        $this->get($this->t->url().'/stream')->assertForbidden();
        $this->get($preview)->assertOk();
        $this->get('/admin/reports')->assertSee('/admin/tracks?target='.$this->t->id);
        $act('show', $this->t->id);
        $this->get($this->t->url().'/stream')->assertOk();
        $act('resolve', Report::first()->id);
        $this->get($preview)->assertNotFound();
        $act('suspend', $this->artist->id);
        $this->get('/@arma')->assertNotFound();
        $this->get($this->t->url())->assertForbidden();
        $this->assertDatabaseCount('moderation_actions', 4);
        $this->actingAs($this->artist->fresh())->get('/library')->assertForbidden();
    }

    public function test_password_recovery_and_email_changes(): void
    {
        Notification::fake();
        $u = $this->fan;
        $this->post('/forgot-password', ['email' => $u->email])->assertRedirect();
        Notification::assertSentTo($u, ResetPassword::class);
        $this->post('/reset-password', ['email' => $u->email, 'token' => Password::createToken($u), 'password' => 'new_password', 'password_confirmation' => 'new_password'])->assertRedirect('/login');
        $this->post('/login', ['login' => $u->email, 'password' => 'new_password'])->assertRedirect('/');
        $this->patch('/settings', ['name' => 'رها', 'username' => 'reha', 'email' => 'new@example.test', 'current_password' => 'new_password'])->assertRedirect('/verify-email');
        $this->assertFalse($u->fresh()->hasVerifiedEmail());
    }

    public function test_login_throttle_and_invalid_registration(): void
    {
        $this->postJson('/register', ['username' => '!!!'])->assertUnprocessable();
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/login', ['login' => 'missing', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/login', ['login' => 'missing', 'password' => 'wrong'])->assertStatus(429);
    }
}
