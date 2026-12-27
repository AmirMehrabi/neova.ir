<?php

namespace Tests\Feature;

use App\Jobs\ProcessTrack;
use App\Models\Artist;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Track;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_credit_needs_approval_and_survives_title_edit(): void
    {
        $singer = User::factory()->create();
        $guest = User::factory()->create();
        $other = Artist::personal($guest);
        $primary = Artist::personal($singer);
        $data = ['title' => 'ابر', 'genre_id' => Genre::create(['name' => 'جاز'])->id, 'visibility' => 'public'];
        $track = $singer->tracks()->create($data + ['artist_id' => $primary->id, 'processing_status' => 'ready', 'published_at' => now()]);
        $data['credits'] = [['artist' => $other->id, 'credit' => 'featured']];
        $this->actingAs($singer)->patchJson($track->url(), $data)->assertOk();
        $this->get($other->url())->assertDontSee('ابر');
        $path = '/credits/'.$other->slug.'/'.$track->slug;
        $this->post($path, ['credit' => 'featured'])->assertForbidden();
        $this->actingAs($guest)->get('/studio/catalog')->assertOk()->assertSee('ابر');
        $this->post($path, ['credit' => 'featured'])->assertRedirect();
        $this->actingAs($singer)->patchJson($track->url(), $data)->assertOk();
        $this->get($other->url())->assertSee('ابر');
        $this->get('/library/following')->assertOk();
    }

    public function test_catalog_upload_release_and_transfer(): void
    {
        Storage::fake('local');
        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create();
        $this->actingAs($admin);
        $this->post('/admin/artists', ['name' => 'رها', 'slug' => 'raha'])->assertRedirect('/artists/raha');
        $artist = Artist::firstOrFail();
        $this->get('/admin/artists')->assertOk();
        $this->get('/studio/catalog?edit='.$artist->id)->assertOk();
        $this->get('/upload')->assertOk();
        $data = ['type' => 'album', 'title' => 'رود', 'artist_id' => $artist->id, 'visibility' => 'private', 'format' => 'ep'];
        $this->actingAs($member)->postJson('/playlists', $data)->assertForbidden();
        $this->get('/admin/artists')->assertForbidden();
        $this->actingAs($admin)->postJson('/playlists', $data)->assertCreated();
        $album = Playlist::firstOrFail();
        $this->get('/admin/upload')->assertOk();
        $this->get('/albums/'.$album->slug)->assertOk();
        $file = Storage::disk('local')->path('test.wav');
        (new Process(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'anoisesrc=duration=1', '-metadata', 'title=Wave', '-metadata', 'genre=Jazz', '-metadata', 'comment=Live', $file]))->mustRun();
        $upload = fn () => new UploadedFile($file, 'test.wav', null, null, true);
        $this->postJson('/studio/inspect', ['audio' => $upload()])->assertOk()->assertJsonPath('title', 'Wave')->assertJsonPath('genre', 'Jazz')->assertJsonPath('description', 'Live');
        $data = ['title' => 'ابر', 'artist_id' => $artist->id, 'genre_id' => Genre::create(['name' => 'جاز'])->id, 'visibility' => 'private', 'album_id' => $album->id, 'rights' => 1];
        $this->actingAs($member)->postJson('/tracks', $data + ['audio' => $upload()])->assertForbidden();
        $this->actingAs($admin)->postJson('/tracks', $data + ['audio' => $upload()])->assertCreated();
        $track = Track::firstOrFail();
        $this->post('/albums/'.$album->slug.'/publish')->assertUnprocessable();
        (new ProcessTrack($track->id))->handle();
        $this->get('/albums/'.$album->slug)->assertOk()->assertSee('ابر');
        $this->actingAs($member)->get($track->url())->assertForbidden();
        $this->post('/albums/'.$album->slug.'/publish')->assertForbidden();
        $this->actingAs($admin)->post('/albums/'.$album->slug.'/publish')->assertRedirect();
        $this->actingAs($member)->get($track->url())->assertOk()->assertSee('رها');
        $this->get('/artists/raha')->assertOk()->assertSee('رود');
        $this->get('/search?q=رها')->assertOk()->assertSee('ابر');
        $this->post('/artists/raha/follow')->assertRedirect();
        $this->get('/feed')->assertOk()->assertSee('ابر');
        $this->post('/artists/raha/claim')->assertRedirect();
        $this->actingAs($admin)->post('/admin/ownership/raha', ['email' => $member->email])->assertRedirect();
        $this->assertSame($admin->id, $track->fresh()->uploaded_by);
        $this->assertSame($member->id, $track->fresh()->user_id);
        $this->actingAs($member)->get('/studio/tracks/'.$track->slug.'/edit')->assertOk();
        $this->get('/')->assertOk();
    }
}
