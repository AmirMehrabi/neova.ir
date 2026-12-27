<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use App\Models\Track;
use App\Support\Media;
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
        Gate::authorize('view', $playlist);
        $tracks = $playlist->tracks()->visible(auth()->id() === $playlist->user_id ? auth()->user() : null)->cards()->get();
        $playlist->setRelation('tracks', $tracks);

        return view('playlist', compact('playlist', 'tracks'));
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
            $list->fill($data)->save();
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
        abort_if($list->type === 'album' && $track->user_id !== auth()->id(), 403);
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
