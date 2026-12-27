<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrackRequest;
use App\Jobs\ProcessTrack;
use App\Models\Artist;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Tag;
use App\Models\Track;
use App\Models\User;
use App\Support\Media;
use App\Support\Metadata;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MusicController extends Controller
{
    public function upload(Track $track): View
    {
        Gate::authorize('update', $track);

        return view('upload', ['track' => $track, 'genres' => Genre::orderBy('name')->get()]);
    }

    public function store(TrackRequest $r, ?Track $track = null): JsonResponse|RedirectResponse
    {
        $new = ! $track;
        $track ??= new Track(['user_id' => $r->user()->id]);
        $track->fill($r->only('title', 'genre_id', 'description', 'visibility'));
        if ($r->has('metadata')) {
            $track->metadata = json_encode($r->validated('metadata'), JSON_UNESCAPED_UNICODE);
        }
        if ($r->hasFile('artwork')) {
            $track->artwork_path = Media::image($r->file('artwork'));
        }
        if ($new) {
            $file = $r->file('audio');
            $track->original_audio_path = $file->store('originals', 'local');
            abort_unless($track->original_audio_path, 500);
            $track->file_size = $file->getSize();
            $track->mime_type = $file->getMimeType();
        }
        DB::transaction(function () use ($r, $track) {
            $before = $track->exists ? Metadata::values(Track::lockForUpdate()->findOrFail($track->id)) : null;
            $r->validate(['artist_id' => 'nullable|integer', 'album_id' => 'nullable|integer', 'disc' => 'nullable|integer|min:1|max:999', 'credits' => 'nullable|array|max:30', 'credits.*.artist' => 'required|integer|exists:artists,id', 'credits.*.credit' => 'required|in:featured,producer,composer,lyrics']);
            $artist = Artist::resolveFor($r->user(), $r->integer('artist_id') ?: $track->artist_id);
            if ($track->exists && $track->artist_id !== $artist->id) {
                abort_if($track->releases()->exists(), 422, 'ابتدا آهنگ را از آلبوم خارج کنید.');
            }
            if ($r->filled('album_id')) {
                abort_unless(! $track->exists && $track->visibility === 'private', 422);
            }
            if ($track->artist_id !== $artist->id && ! $artist->owners()->exists()) {
                $track->user_id = $r->user()->id;
            }
            $track->uploaded_by ??= $r->user()->id;
            $track->artist_id = $artist->id;
            $track->user_id = $artist->owners()->first()?->id ?? $track->user_id;
            $track->save();
            if ($r->filled('album_id')) {
                $album = Playlist::lockForUpdate()->where('type', 'album')->findOrFail($r->integer('album_id'));
                Gate::authorize('update', $album);
                abort_unless($album->album?->artist_id === $artist->id && $album->visibility === 'private', 403);
                abort_if($album->tracks()->count() >= config('neova.playlist'), 422);
                $album->tracks()->syncWithoutDetaching([$track->id => ['position' => 1 + (int) $album->tracks()->reorder()->max('position'), 'disc' => $r->integer('disc', 1)]]);
            }
            if ($r->has('credits') || $r->has('replace_credits')) {
                $approved = $track->credits()->wherePivot('approved', true)->get()->map(fn ($a) => $a->id.'-'.$a->pivot->credit);
                $track->credits()->detach();
                foreach (collect($r->input('credits', []))->unique(fn ($c) => $c['artist'].'-'.$c['credit']) as $credit) {
                    $other = Artist::findOrFail($credit['artist']);
                    $track->credits()->attach($other->id, ['credit' => $credit['credit'], 'approved' => $other->manages($r->user()) || $approved->contains($other->id.'-'.$credit['credit'])]);
                }
            }
            $ids = [];
            foreach ($r->input('tags') ?? [] as $tag) {
                $ids[] = Tag::firstOrCreate(['name' => $tag])->id;
            }
            $track->tags()->sync($ids);
            if ($before) {
                Metadata::record($track, $before, Metadata::values($track->fresh()), 'ویرایش در استودیو');
            }
        });
        if ($new) {
            ProcessTrack::dispatch($track->id);
        }

        return $r->expectsJson() ? response()->json(['url' => $track->url(), 'destination' => $track->visibility === 'private' && $track->user_id !== $r->user()->id ? '/admin/tracks' : $track->url()], $new ? 201 : 200) : redirect('/studio/tracks');
    }

    public function show(Track $track): View
    {
        Gate::authorize('view', $track);
        $track->load('user', 'genre', 'tags')->loadCount('plays', 'comments', 'likes', 'reposts');
        $comments = $track->comments()->whereNull('parent_id')->with('user', 'replies.user')->latest()->paginate(25);
        $similar = Track::visible()->cards()->whereKeyNot($track->id)->orderByRaw('genre_id = ? desc', [$track->genre_id])->latest()->limit(6)->get();

        return view('track', compact('track', 'comments', 'similar'));
    }

    public function stream(Track $track): BinaryFileResponse
    {
        Gate::authorize('view', $track);
        $wave = request()->is('*/waveform');
        $file = $wave ? $track->waveform_path : $track->stream_audio_path;
        abort_unless($file && Storage::disk('local')->exists($file), 404);

        return response()->file(Storage::disk('local')->path($file), ['Content-Type' => $wave ? 'application/json' : 'audio/mpeg', 'Cache-Control' => 'private, no-store', 'Accept-Ranges' => 'bytes'])->setPrivate();
    }

    public function image(string $name): BinaryFileResponse
    {
        $path = Storage::disk('local')->path('images/'.$name);
        abort_unless(is_file($path), 404);
        $source = str($name)->after('thumb-')->toString();
        $viewer = auth()->user();
        $visible = Artist::listed()->where(fn ($q) => $q->where('avatar_path', $source)->orWhere('banner_path', $source))->exists() || User::active()->where(fn ($q) => $q->where('avatar_path', $source)->orWhere('banner_path', $source))->exists()
            || Track::visible($viewer)->where('artwork_path', $source)->exists()
            || Playlist::visible($viewer)->where('artwork_path', $source)->exists()
            || ($viewer && $viewer->tracks()->where('artwork_path', $source)->exists());
        abort_unless($visible, 404);

        return response()->file($path, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-cache']);
    }

    public function status(Track $track): JsonResponse
    {
        Gate::authorize('update', $track);

        return response()->json($track->only('processing_status', 'processing_error'));
    }

    public function retry(Track $track): RedirectResponse
    {
        Gate::authorize('update', $track);
        abort_unless(Track::whereKey($track->id)->where('processing_status', 'failed')->update(['processing_status' => 'pending']), 409);
        ProcessTrack::dispatch($track->id);

        return back();
    }

    public function destroy(Track $track): RedirectResponse
    {
        Gate::authorize('update', $track);
        $track->delete();

        return redirect('/studio/tracks');
    }

    public function progress(Request $r, Track $track): JsonResponse
    {
        Gate::authorize('view', $track);
        $user = $r->user();
        $data = $r->validate(['position' => 'required|integer|min:0|max:'.$track->duration_ms]);
        $key = ['user_id' => $user->id, 'track_id' => $track->id];
        DB::table('listening_histories')->upsert([$key + $data + ['created_at' => now(), 'updated_at' => now()]], array_keys($key), ['position', 'updated_at']);

        return response()->json(['ok' => true]);
    }

    public function play(Request $r, Track $track): JsonResponse
    {
        Gate::authorize('view', $track);
        $r->validate(['session_key' => 'required|uuid', 'listened_ms' => 'required|integer|min:'.ceil(min(30000, $track->duration_ms * .8))]);
        $listener = $r->user() ? 'u'.$r->user()->id : 'g'.hash('sha256', $r->session()->getId());
        $added = DB::transaction(function () use ($r, $track, $listener) {
            Track::whereKey($track->id)->lockForUpdate()->firstOrFail();
            if ($track->plays()->where('listener', $listener)->where('created_at', '>', now()->subMinutes(30))->exists()) {
                return false;
            }

            return (bool) DB::table('plays')->insertOrIgnore(['listener' => $listener, 'user_id' => $r->user()?->id, 'track_id' => $track->id, 'session_key' => $r->session_key, 'created_at' => now(), 'updated_at' => now()]);
        }, 3);

        return response()->json(['counted' => $added]);
    }
}
