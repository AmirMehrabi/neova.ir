<?php

namespace Tests\Feature;

use App\Jobs\PrepareReleaseTrack;
use App\Models\Artist;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Track;
use App\Models\User;
use App\Support\ReleasePublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ReleaseTest extends TestCase
{
    use RefreshDatabase;

    private function stage(string $url, int $number): array
    {
        $path = Storage::disk('local')->path("song$number.wav");
        (new Process(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'anullsrc=d=1', '-metadata', 'album=Demo', '-metadata', 'title=Original', '-metadata', "track=$number", $path]))->mustRun();
        $id = $this->postJson($url.'/files', ['audio' => new UploadedFile($path, "song$number.wav", null, null, true)])
            ->assertOk()->assertJsonPath('metadata.title', 'Original')->assertJsonPath('metadata.album', 'Demo')->json('id');

        return ['id' => $id, 'title' => "Edited $number", 'filename' => 'changed.wav', 'disc' => 2, 'number' => $number, 'genre_id' => Genre::firstOrCreate(['name' => 'جاز'])->id, 'composer' => 'Composer', 'artist' => 'Performer', 'tags' => 'live, demo'];
    }

    private function createSession(User $user): string
    {
        return '/studio/releases/'.$this->actingAs($user)->postJson('/studio/releases')->assertOk()->json('id');
    }

    public function test_album_stays_out_of_catalog_until_every_file_is_ready(): void
    {
        Storage::fake('local');
        Queue::fake();
        $user = User::factory()->create();
        $url = $this->createSession($user);
        $one = $this->stage($url, 1);
        $two = $this->stage($url, 2);
        $cover = $this->postJson($url.'/files', ['artwork' => UploadedFile::fake()->image('cover.jpg')])->assertOk()->json('id');
        $this->get($url.'/files/'.$cover.'/cover')->assertOk();
        $payload = ['format' => 'ep', 'title' => 'My album', 'rows' => [$two, $one], 'contribution' => false, 'coverId' => $cover, 'rights' => true];
        $this->postJson($url, ['action' => 'draft'] + $payload)->assertOk();
        $this->get($url)->assertOk();
        $this->get('/studio/submissions')->assertOk()->assertSee('My album');
        $this->postJson($url, ['action' => 'publish'] + $payload)->assertJsonPath('state', 'processing');
        $this->postJson($url, ['action' => 'publish'] + $payload)->assertForbidden();
        Queue::assertPushed(PrepareReleaseTrack::class);
        $job = new PrepareReleaseTrack((int) basename($url));
        $job->handle(new ReleasePublisher);
        $this->assertDatabaseCount('tracks', 0);
        $this->assertDatabaseCount('playlists', 0);
        $job->handle(new ReleasePublisher);
        $job->handle(new ReleasePublisher);
        $album = Playlist::sole();
        $this->assertSame('public', $album->visibility);
        $this->assertSame('ep', $album->album->format);
        $this->assertSame(['Edited 2', 'Edited 1'], $album->tracks->pluck('title')->all());
        $track = $album->tracks->first();
        $this->assertSame(2, $track->pivot->disc);
        $this->assertSame('Composer', json_decode($track->metadata, true)['composer']);
        $this->assertSame(2, $track->tags->count());
        $this->get('/studio/tracks/'.$track->slug.'/edit')->assertOk()->assertSee('changed.wav');
        $this->patchJson($track->url(), ['title' => $track->title, 'visibility' => 'public', 'genre_id' => $track->genre_id, 'metadata' => ['composer' => 'Revised']])->assertOk();
        $this->assertSame('Revised', json_decode($track->refresh()->metadata, true)['composer']);
        $this->getJson($url.'/status')->assertJsonPath('state', 'published');
    }

    public function test_contribution_requires_review_and_does_not_transfer_ownership(): void
    {
        Storage::fake('local');
        Queue::fake();
        $author = User::factory()->create();
        $manager = User::factory()->create();
        $artist = Artist::personal($manager);
        $admin = User::factory()->create(['role' => 'admin']);
        $url = $this->createSession($author);
        $row = $this->stage($url, 1);
        $payload = ['artist_id' => $artist->id, 'format' => 'single', 'rows' => [$row], 'source' => 'Permission from artist', 'rights' => true];
        $this->postJson($url, ['action' => 'publish', 'contribution' => false] + $payload)->assertForbidden();
        $payload['contribution'] = true;
        $this->postJson($url, ['action' => 'submit'] + $payload)->assertJsonPath('state', 'pending');
        $this->postJson($url, ['action' => 'approve'] + $payload)->assertForbidden();
        $this->postJson($url, ['action' => 'draft'] + $payload)->assertForbidden();
        $this->get('/admin/submissions')->assertForbidden();
        $this->actingAs($manager)->get($url.'/files/'.$row['id'].'/audio')->assertNotFound();
        $other = $this->createSession($manager);
        $this->postJson($other, ['action' => 'draft'] + $payload)->assertUnprocessable();
        $this->actingAs($admin)->get('/admin/submissions')->assertOk();
        $this->get($url)->assertOk();
        $this->get($url.'/files/'.$row['id'].'/audio')->assertOk();
        $this->postJson($url, ['action' => 'changes', 'reason' => 'Please revise'])->assertOk();
        $this->actingAs($author)->get($url)->assertSee('Please revise');
        $this->postJson($url, ['action' => 'submit'] + $payload)->assertOk();
        Queue::assertNothingPushed();
        $this->assertDatabaseCount('tracks', 0);
        $payload['rows'][0]['title'] = 'Corrected';
        $this->actingAs($admin)->postJson($url, ['action' => 'approve'] + $payload)->assertOk();
        (new PrepareReleaseTrack((int) basename($url)))->handle(new ReleasePublisher);
        $track = Track::sole();
        $this->assertSame('Corrected', $track->title);
        $this->assertSame($author->id, $track->uploaded_by);
        $this->assertSame($manager->id, $track->user_id);
        $this->assertFalse($author->can('update', $track));
        $this->assertDatabaseCount('submission_reviews', 2);
    }

    public function test_staging_supported_formats_and_expiring_only_abandoned_drafts(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $url = $this->createSession($user);
        $row = $this->stage($url, 1);
        $this->postJson($url, ['action' => 'draft', 'format' => 'single', 'rows' => [$row], 'contribution' => false])->assertOk();
        $abandoned = $this->createSession($user);
        $disk = Storage::disk('local');
        foreach (['ogg', 'flac', 'm4a', 'mp3'] as $ext) {
            $file = $disk->path('song.'.$ext);
            $cmd = ['ffmpeg', '-v', 'error', '-i', $disk->path('song1.wav')];
            if ($ext === 'mp3') {
                array_push($cmd, '-f', 'lavfi', '-i', 'color=orange:s=80x80:d=1', '-map', '0:a', '-map', '1:v', '-frames:v', '1', '-c:v', 'mjpeg', '-disposition:v', 'attached_pic');
            }
            (new Process([...$cmd, '-metadata', 'artist=Performer', '-metadata', 'composer=Composer', $file]))->mustRun();
            $response = $this->postJson($abandoned.'/files', ['audio' => new UploadedFile($file, 'song.'.$ext, null, null, true)])
                ->assertOk()->assertJsonPath('metadata.artist', 'Performer')->assertJsonPath('metadata.composer', 'Composer');
            if ($ext === 'mp3') {
                $response->assertJsonPath('cover', true);
            }
        }
        $this->travel(2)->days();
        $this->artisan('neova:clean')->assertSuccessful();
        $this->get($abandoned)->assertNotFound();
        $this->get($url.'/files/'.$row['id'].'/audio')->assertOk();
    }

    public function test_failed_conversion_keeps_draft_private_until_retry(): void
    {
        Storage::fake('local');
        Queue::fake();
        $url = $this->createSession(User::factory()->create());
        $row = $this->stage($url, 1);
        $data = ['action' => 'publish', 'rights' => true, 'format' => 'single', 'private' => true, 'contribution' => false, 'rows' => [$row]];
        $this->postJson($url, $data)->assertOk();
        $job = new PrepareReleaseTrack((int) basename($url));
        $job->failed(new \RuntimeException);
        $this->getJson($url.'/status')->assertJsonPath('state', 'failed');
        $this->assertDatabaseCount('tracks', 0);
        $this->postJson($url, $data)->assertOk();
        $job->handle(new ReleasePublisher);
        $this->assertSame('private', Track::sole()->visibility);
        $this->assertFalse(Track::visible()->exists());
    }

    public function test_suggestions_can_be_withdrawn_or_rejected_without_creating_an_artist(): void
    {
        Storage::fake('local');
        Queue::fake();
        $url = $this->createSession(User::factory()->create());
        $row = $this->stage($url, 1);
        $data = ['action' => 'submit', 'format' => 'single', 'contribution' => true, 'rows' => [$row], 'suggestion' => 'New artist'];
        $this->postJson($url, $data)->assertJsonValidationErrors('rights');
        $data['rights'] = true;
        $this->postJson($url, $data)->assertJsonValidationErrors('source');
        $data['source'] = 'Artist permission';
        $this->postJson($url, $data)->assertOk();
        $this->postJson($url, ['action' => 'withdraw'])->assertJsonPath('state', 'draft');
        $this->postJson($url, $data)->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->postJson($url, ['action' => 'reject', 'reason' => 'Insufficient information'])->assertJsonPath('state','rejected');
        $this->assertDatabaseCount('artists',0);
        Queue::assertNothingPushed();
    }
}
