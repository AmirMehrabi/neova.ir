<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Track;
use App\Support\Media;
use App\Support\Metadata;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CollectionController extends Controller
{
    public function show(Playlist $playlist): View
    {
        abort_if(request()->is('albums/*') && ! $playlist->album, 404);
        Gate::authorize('view', $playlist);
        $tracks = $playlist->tracks()->visible($playlist->user_id === auth()->id() ? auth()->user() : null)->cards()->get();
        $playlist->setRelation('tracks', $tracks);
        $available = collect();
        if ($playlist->album && Gate::allows('update', $playlist)) {
            $available = Track::visible(auth()->user())->whereNotIn('id', $tracks->modelKeys())->when($playlist->album->format !== 'compilation' || auth()->user()->role !== 'admin', fn ($q) => $q->where('artist_id', $playlist->album->artist_id))->when($playlist->visibility === 'public', fn ($q) => $q->where('visibility', 'public'))->orderBy('title')->limit(500)->get();
        }

        return view('playlist', compact('playlist', 'tracks', 'available'));
    }

    public function store(Request $r, ?Playlist $playlist = null): JsonResponse|RedirectResponse
    {
        if ($playlist) {
            Gate::authorize('update', $playlist);
        }
        $data = $r->validate(['title' => 'required|string|max:150', 'description' => 'nullable|string|max:4000', 'artwork' => Media::imageRules(), 'type' => $playlist ? 'sometimes|in:'.$playlist->type : 'required|in:playlist,album', 'visibility' => 'required|in:public,private', 'released_at' => 'nullable|date', 'track_id' => 'nullable|integer']);
        unset($data['artwork'],$data['track_id']);
        if ($r->hasFile('artwork')) {
            $data['artwork_path'] = Media::image($r->file('artwork'));
        }
        $creating = ! $playlist;
        $list = DB::transaction(function () use ($playlist, $data, $r) {
            $list = $playlist ?? new Playlist(['user_id' => auth()->id()]);
            $before = $playlist?->album ? Metadata::values(Playlist::lockForUpdate()->findOrFail($playlist->id)) : null;
            $list->fill($data);
            if ($list->type === 'album') {
                $r->validate(['artist_id' => 'nullable|integer', 'label' => 'nullable|string|max:150', 'format' => 'nullable|in:'.implode(',', array_keys(Album::FORMATS))]);
                $artist = Artist::resolveFor($r->user(), $r->integer('artist_id') ?: $list->album?->artist_id);
                abort_if($list->album && $artist->id !== $list->album->artist_id, 422);
                $list->user_id = $artist->owners()->first()?->id ?? $list->user_id;
                if ($list->exists && $list->visibility === 'public' && $list->tracks()->where(fn ($q) => $q->where('processing_status', '!=', 'ready')->orWhere('hidden', true)->orWhere('visibility', 'private'))->exists()) {
                    abort(422, 'ابتدا همه آهنگ‌ها را آماده و عمومی کنید.');
                }
                $list->save();
                if ($list->album && $list->album->format === 'compilation' && $r->filled('format') && $r->format !== 'compilation') {
                    abort_if($list->tracks()->where('artist_id', '!=', $artist->id)->exists(), 422);
                }
                $list->album()->updateOrCreate([], ['artist_id' => $artist->id] + $r->only('format', 'label'));
                $list->unsetRelation('album');
                if ($before) {
                    Metadata::record($list, $before, Metadata::values($list->fresh()), 'ویرایش آلبوم');
                }
            } else {
                $list->save();
            }
            if ($r->filled('track_id')) {
                $this->attach($list, Track::visible(auth()->user())->findOrFail($r->track_id));
            }

            return $list;
        });

        return $r->expectsJson() ? response()->json(['id' => $list->id, 'url' => $list->url()], $creating ? 201 : 200) : redirect($list->url());
    }

    private function attach(Playlist $list, Track $track): void
    {
        Gate::authorize('view', $track);
        if ($list->type === 'album') {
            abort_unless($list->album && ($track->artist_id === $list->album->artist_id || (! $track->artist_id && $track->user_id === $list->user_id) || ($list->album->format === 'compilation' && auth()->user()->role === 'admin')), 403);
            abort_if($list->visibility === 'public' && $track->visibility !== 'public', 422);
        }
        if ($list->tracks()->whereKey($track->id)->exists()) {
            return;
        }
        abort_if($list->tracks()->count() >= config('neova.playlist'), 422);
        $list->tracks()->attach($track->id, ['position' => 1 + (int) $list->tracks()->reorder()->max('playlist_track.position')]);
    }

    public function member(Request $r, Playlist $playlist, Track $track): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $playlist);
        DB::transaction(function () use ($r, $playlist, $track) {
            Playlist::lockForUpdate()->findOrFail($playlist->id);
            if ($r->isMethod('delete')) {
                $playlist->tracks()->detach($track->id);
            } else {
                $this->attach($playlist, $track);
            }
        });

        return $r->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function order(Request $r, Playlist $playlist): JsonResponse
    {
        Gate::authorize('update', $playlist);
        $ids = $r->validate(['ids' => 'required|array|max:'.config('neova.playlist'), 'ids.*' => 'integer|distinct'])['ids'];
        DB::transaction(function () use ($playlist, $ids) {
            Playlist::lockForUpdate()->findOrFail($playlist->id);
            $all = $playlist->tracks()->visible(auth()->user())->pluck('tracks.id')->all();
            abort_unless(count($all) === count($ids) && ! array_diff($all, $ids), 422);
            foreach (array_values($ids) as $i => $id) {
                $playlist->tracks()->updateExistingPivot($id, ['position' => $i]);
            }
        });

        return response()->json(['ok' => true]);
    }

    public function save(Request $r, Playlist $playlist): JsonResponse
    {
        abort_if(request()->is('albums/*') && ! $playlist->album, 404);
        Gate::authorize('view', $playlist);
        abort_if($playlist->visibility !== 'public', 403);
        $rel = $r->user()->savedLists();
        if ($r->isMethod('delete')) {
            $rel->detach($playlist->id);
        } else {
            $rel->syncWithoutDetaching([$playlist->id]);
        }

        return response()->json(['ok' => true]);
    }

    public function destroy(Playlist $playlist): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $playlist);
        $playlist->delete();

        return request()->expectsJson() ? response()->json(['ok' => true]) : redirect('/library/playlists');
    }
}
