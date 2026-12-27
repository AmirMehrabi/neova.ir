<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Track;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MetadataTest extends TestCase
{
    use RefreshDatabase;

    private function song(): Track
    {
        $owner = User::factory()->create();

        return $owner->tracks()->create(['title' => 'Original', 'visibility' => 'public', 'processing_status' => 'ready', 'artist_id' => Artist::personal($owner)->id, 'genre_id' => Genre::create(['name' => 'جاز'])->id, 'metadata' => json_encode(['filename' => 'private.wav', 'composer' => 'Alice'])]);
    }

    private function form(string $path): array
    {
        $response = $this->get($path)->assertOk();
        preg_match('/name="version" value="([^"]+)"/', $response->getContent(), $match);

        return ['version' => $match[1], 'summary' => 'Source liner notes'];
    }

    public function test_admin_can_compare_approve_and_revert_without_overwriting_other_edits(): void
    {
        $track = $this->song();
        $path = '/metadata/track/'.$track->id;
        $fan = User::factory()->create();
        $this->actingAs($fan)->get($path)->assertDontSee('private.wav');
        $this->post($path, $this->form($path) + ['composer' => 'Bob', 'title' => 'Corrected', 'filename' => 'evil', 'visibility' => 'private', 'tags' => 'one,two'])->assertRedirect('/studio/edits');
        $this->assertSame('Original', $track->fresh()->title);
        $this->get('/studio/edits')->assertSee('Bob');
        $url = '/admin/revisions/'.DB::table('metadata_revisions')->value('id');
        $approve = ['decision' => 'approve', 'feedback' => 'Verified'];
        $this->post($url, $approve)->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/studio/edits')->assertDontSee('Bob');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/revisions')->assertSee('Source liner notes');
        $this->get($url)->assertOk()->assertSee('Alice')->assertSee('Bob');
        $track->update(['description' => 'New notes']);
        $this->post($url, $approve)->assertRedirect();
        $this->post($url, $approve)->assertStatus(409);
        $track->refresh();
        $this->assertSame('Corrected', $track->title);
        $this->assertSame('New notes', $track->description);
        $this->assertSame('public', $track->visibility);
        $this->assertSame(['filename' => 'private.wav', 'composer' => 'Bob'], collect(json_decode($track->metadata, true))->sortKeysDesc()->all());
        $this->assertSame(2, $track->tags()->count());
        $this->post($url, ['decision' => 'revert', 'feedback' => 'Source corrected'])->assertRedirect();
        $this->assertSame('Original', $track->refresh()->title);
        $this->assertSame('New notes', $track->description);
        $this->assertDatabaseHas('metadata_revisions', ['state' => 'reverted']);
        $this->actingAs($fan)->get('/studio/edits')->assertSee('Verified');
    }

    public function test_stale_suggestion_can_only_be_rejected_and_private_tracks_cannot_be_proposed(): void
    {
        $track = $this->song();
        $path = '/metadata/track/'.$track->id;
        $fan = User::factory()->create();
        $this->actingAs($fan)->post($path, $this->form($path) + ['title' => 'Proposed'])->assertRedirect();
        $url = '/admin/revisions/'.DB::table('metadata_revisions')->value('id');
        $this->actingAs($track->user)->post($path, $this->form($path) + ['title' => 'Owner edit'])->assertRedirect();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertSee('Owner edit');
        $this->postJson($url, ['decision' => 'approve', 'feedback' => 'ok'])->assertUnprocessable();
        $this->post($url, ['decision' => 'reject', 'feedback' => 'Outdated'])->assertRedirect();
        $this->assertSame('Owner edit', $track->fresh()->title);
        $track->update(['visibility' => 'private']);
        $this->actingAs($fan)->get($path)->assertNotFound();
        $this->post($path, ['title' => 'New title'])->assertNotFound();
        $this->get('/studio/edits')->assertSee('Outdated');
    }

    public function test_album_and_its_tracks_are_independently_editable_and_searchable(): void
    {
        $track = $this->song();
        $album = Playlist::create(['type' => 'album', 'title' => 'Record', 'user_id' => $track->user_id, 'visibility' => 'public']);
        $album->album()->create(['artist_id' => $track->artist_id]);
        $album->tracks()->attach($track->id, ['position' => 1]);
        $path = '/metadata/album/'.$album->id;
        $this->actingAs(User::factory()->create())->get('/albums/'.$album->slug)->assertSee('/metadata/track/'.$track->id)->assertSee($path);
        $this->post($path, $this->form($path) + ['label' => 'New label'])->assertRedirect();
        $this->assertNull($album->fresh()->album->label);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/albums?q=Record')->assertSee($path);
        $this->get('/admin/tracks?q=Record&type=album')->assertSee('Original');
        $this->get('/admin/tracks?type=single')->assertDontSee('Original');
        $this->post('/admin/revisions/'.DB::table('metadata_revisions')->value('id'), ['decision' => 'approve', 'feedback' => 'ok'])->assertRedirect();
        $this->assertSame('New label', $album->fresh()->album->label);
        $song = '/metadata/track/'.$track->id;
        $this->post($song, $this->form($song) + ['number' => 4, 'disc' => 2, 'composer' => 'Changed'])->assertRedirect();
        $this->assertSame(4, json_decode($track->fresh()->metadata, true)['number']);
        $this->assertSame(1,$album->tracks()->count());
    }
}
