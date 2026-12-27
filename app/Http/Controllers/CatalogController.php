<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Track;
use App\Models\User;
use App\Support\Media;
use App\Support\Persian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function show(Artist $artist, string $tab = 'all'): View
    {
        abort_unless(Artist::listed()->whereKey($artist)->exists(), 404);
        $tracks = Track::visible()->cards()->where(fn ($q) => $q->where('artist_id', $artist->id)->orWhereHas('credits', fn ($c) => $c->where('artist_id', $artist->id)->where('approved', true)))->latest('published_at')->paginate(24);
        $albums = Playlist::visible()->whereHas('album', fn ($q) => $q->where('artist_id', $artist->id))->latest()->paginate(12, ['*'], 'releases');

        return view('artist', compact('artist', 'tracks', 'albums', 'tab'));
    }

    public function manage(Request $r): View
    {
        if ($r->is('admin/artists', 'admin/ownership')) {
            $r->validate(['q' => 'nullable|string|max:150']);
            $artists = Artist::with('owners', 'claims')->when($r->is('admin/ownership'), fn ($q) => $q->has('claims'))
                ->when($r->filled('q'), fn ($q) => $q->where('search_key', 'like', '%'.Persian::key($r->q).'%'))
                ->orderBy('name')->paginate(20)->withQueryString();

            return view('catalog', compact('artists'));
        }
        $artists = Artist::choices($r->user())->with('owners', 'claims')->get();
        $edit = $r->filled('edit') ? $artists->firstWhere('id', $r->integer('edit')) : null;
        $albums = Playlist::whereHas('album', fn ($q) => $q->whereIn('artist_id', $artists->modelKeys()))->latest()->paginate(30);
        $pending = DB::table('artist_track')->join('tracks', 'tracks.id', '=', 'artist_track.track_id')->whereNull('tracks.deleted_at')->where('tracks.visibility', 'public')->where('tracks.processing_status', 'ready')->where('tracks.hidden', false)->where('approved', false)->whereIn('artist_track.artist_id', $artists->modelKeys())->get(['artist_track.*', 'tracks.title', 'tracks.slug']);

        return view('catalog', compact('artists', 'edit', 'albums', 'pending'));
    }

    public function save(Request $r, ?Artist $artist = null): RedirectResponse
    {
        abort_unless($artist ? $artist->manages($r->user()) : $r->user()->can('admin'), 403);
        $data = $r->validate(['name' => 'required|string|max:100', 'english' => 'nullable|string|max:100', 'location' => 'nullable|string|max:150', 'style' => 'nullable|string|max:100', 'website' => 'nullable|url:http,https|max:250', 'bio' => 'nullable|string|max:4000', 'avatar' => Media::imageRules(), 'banner' => Media::imageRules()]);
        if (! $artist) {
            $data += $r->validate(['slug' => 'required|regex:/^[a-z0-9_-]{3,60}$/|unique:artists,slug']);
            $artist = new Artist;
        }
        foreach (['avatar', 'banner'] as $key) {
            if ($r->hasFile($key)) {
                $data[$key.'_path'] = Media::image($r->file($key));
            }unset($data[$key]);
        }
        if ($r->user()->can('admin')) {
            $data['is_verified_artist'] = $r->boolean('verified');
        }
        $artist->fill($data)->save();

        return redirect($artist->url());
    }

    public function interact(Request $r, Artist $artist, string $action): RedirectResponse
    {
        abort_if($artist->manages($r->user()) && $action === 'claim', 403);
        $relation = $action === 'claim' ? $artist->claims() : $artist->followers();
        if ($r->boolean('remove')) {
            $relation->detach($r->user()->id);
        } else {
            $relation->syncWithoutDetaching([$r->user()->id]);
        }

        return back()->with('status', 'درخواست ثبت شد.');
    }

    public function transfer(Request $r, Artist $artist): RedirectResponse
    {
        $r->validate(['email' => 'required|email']);
        $owner = User::active()->whereNotNull('email_verified_at')->whereEmail(strtolower($r->email))->firstOrFail();
        DB::transaction(function () use ($artist, $owner, $r) {
            if (! $r->boolean('reject')) {
                $artist->owners()->sync([$owner->id]);
                if ($artist->personal_id !== $owner->id) {
                    $artist->update(['personal_id' => null]);
                }
                $artist->tracks()->update(['user_id' => $owner->id]);
                Playlist::whereHas('album', fn ($q) => $q->where('artist_id', $artist->id))->update(['user_id' => $owner->id]);
            }
            $artist->claims()->detach($owner->id);
        });

        return back()->with('status', 'درخواست مالکیت بررسی شد.');
    }

    public function approve(Request $r, Artist $artist, Track $track): RedirectResponse
    {
        abort_unless($artist->manages($r->user()), 403);
        $credit = DB::table('artist_track')->where('artist_id', $artist->id)->where('track_id', $track->id)->where('credit', $r->string('credit')->toString())->where('approved', false);
        if ($r->boolean('reject')) {
            $credit->delete();
        } else {
            $credit->update(['approved' => true]);
        }

        return back();
    }

    public function publish(Playlist $playlist): RedirectResponse
    {
        Gate::authorize('update', $playlist);
        DB::transaction(function () use ($playlist) {
            $list = Playlist::lockForUpdate()->findOrFail($playlist->id);
            abort_unless($list->album && $list->visibility === 'private', 422);
            $tracks = $list->tracks()->lockForUpdate()->get();
            abort_if($tracks->isEmpty(), 422);
            foreach ($tracks as $track) {
                abort_if($track->hidden || $track->processing_status !== 'ready', 422);
                if ($track->visibility === 'private') {
                    Gate::authorize('update', $track);
                    abort_unless($track->artist_id === $list->album->artist_id, 403);
                    $track->update(['visibility' => 'public', 'published_at' => now()]);
                }
            }
            $list->update(['visibility' => 'public']);
        });

        return redirect($playlist->url());
    }

    public function inspect(Request $r): JsonResponse
    {
        $r->validate(['audio' => 'required|file|extensions:wav,flac,ogg,m4a,mp3|max:'.config('neova.audio_mb') * 1024]);

        return response()->json(Media::inspect($r->file('audio'), $r->user()));
    }
}
