<?php

namespace App\Support;

use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Tag;
use App\Models\Track;
use App\Models\User;
use App\Notifications\Activity;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ReleasePublisher
{
    public function publish(object $session): void
    {
        $data = json_decode($session->payload, true);
        $uploader = User::active()->findOrFail($session->user_id);
        $manager = $uploader;
        if ($session->contribution) {
            $review = DB::table('submission_reviews')->where('session_id', $session->id)->latest('id')->first();
            abort_unless($review?->decision === 'approve', 403);
            $manager = User::active()->where('role', 'admin')->findOrFail($review->reviewer_id);
        }
        $artist = empty($data['artist_id']) && $session->contribution
            ? Artist::create(['name' => $data['suggestion'], 'slug' => 'artist-'.str()->lower(str()->ulid())])
            : Artist::resolveFor($manager, $data['artist_id']);
        $owner = $artist->owners()->active()->first()?->id ?? $manager->id;
        $files = DB::table('upload_files')->where('session_id', $session->id)->get()->keyBy('id');
        $album = null;
        $position = 0;
        if (! empty($data['existing'])) {
            $album = Playlist::where('visibility', 'private')->lockForUpdate()->findOrFail($data['existing']);
            abort_unless($album->album?->artist_id === $artist->id && ! $session->contribution, 403);
            $existing = $album->tracks()->lockForUpdate()->get();
            abort_if($existing->count() + count($data['rows']) > config('neova.playlist'), 422);
            foreach ($existing as $track) {
                abort_if($track->hidden || $track->processing_status !== 'ready', 422);
                if ($track->visibility === 'private') {
                    abort_unless($track->artist_id === $artist->id && $manager->can('update', $track), 403);
                    $track->update(['visibility' => 'public', 'published_at' => now()]);
                }
                $position = max($position, $track->pivot->position);
            }
        }
        if ($data['format'] !== 'single') {
            $album ??= new Playlist(['type' => 'album', 'user_id' => $owner]);
            $album->fill(['title' => $data['title'], 'visibility' => 'public', 'description' => $data['description'] ?? null, 'released_at' => $data['date'] ?? null, 'artwork_path' => $files->get($data['coverId'] ?? null)?->cover ?? $album->artwork_path])->save();
            $album->album()->updateOrCreate([], ['artist_id' => $artist->id, 'format' => $data['format'], 'label' => $data['label'] ?? null]);
        }
        foreach ($data['rows'] as $row) {
            $file = $files->get($row['id']);
            $track = Track::create([
                'user_id' => $owner, 'artist_id' => $artist->id, 'uploaded_by' => $uploader->id,
                'title' => $row['title'], 'genre_id' => $row['genre_id'], 'description' => $row['description'] ?? null,
                'metadata' => json_encode(Arr::only($row, [...array_keys(Track::FILE_FIELDS), 'number', 'disc']), JSON_UNESCAPED_UNICODE),
                'artwork_path' => $files->get($row['coverId'] ?? null)?->cover,
                'checksum' => $file->checksum, 'original_audio_path' => $file->path, 'mime_type' => $file->mime, 'file_size' => $file->size,
                'duration_ms' => $file->duration_ms, 'stream_audio_path' => $file->stream_audio_path, 'waveform_path' => $file->waveform_path,
                'processing_status' => 'ready', 'visibility' => empty($data['private']) ? 'public' : 'private', 'published_at' => now(),
            ]);
            foreach (collect($row['credits'] ?? [])->unique(fn ($credit) => $credit['artist'].'-'.$credit['credit']) as $credit) {
                $other = Artist::findOrFail($credit['artist']);
                $track->credits()->attach($other->id, ['credit' => $credit['credit'], 'approved' => $other->manages($manager)]);
            }
            $tags = collect(preg_split('/[,،#]/u', $row['tags'] ?? ''))->map(fn ($tag) => trim($tag))->filter()->unique();
            $track->tags()->sync($tags->map(fn ($name) => Tag::firstOrCreate(['name' => $name])->id)->all());
            $album?->tracks()->attach($track->id, ['position' => ++$position, 'disc' => $row['disc']]);
        }
        $url = $album ? '/albums/'.$album->slug : $track->url();
        DB::table('upload_sessions')->where('id', $session->id)->update(['state' => 'published', 'destination' => $url, 'updated_at' => now()]);
        $uploader->notify(new Activity('اثر شما منتشر شد.', $url));
    }
}
