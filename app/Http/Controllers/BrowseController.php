<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use App\Models\Comment;
use App\Models\Genre;
use App\Models\Play;
use App\Models\Playlist;
use App\Models\Track;
use App\Models\User;
use App\Support\Persian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BrowseController extends Controller
{
    private function lists(): Builder
    {
        return Playlist::with(['user', 'tracks' => fn ($q) => $q->visible()->limit(1)])->latest('playlists.id');
    }

    public function home(Request $r): View
    {
        $u = $r->user();
        $base = fn () => Track::visible()->cards();
        $featuredIds = Cache::remember('featured-v2', 300, fn () => DB::table('featured_tracks')->latest('id')->limit(12)->pluck('track_id')->all());
        $trendIds = Cache::remember('trending-v2', 300, fn () => Track::visible()->withCount(['plays as weekly' => fn ($q) => $q->where('created_at', '>=', now()->subWeek())])->orderByDesc('weekly')->latest('published_at')->limit(16)->pluck('tracks.id')->all());
        $trending = $base()->whereKey($trendIds)->get()->sortBy(fn ($t) => array_search($t->id, $trendIds))->values();
        $featured = $base()->whereKey($featuredIds)->get();
        $new = $base()->latest('published_at')->latest('id')->limit(14)->get();
        $follow = $u?->following()->pluck('users.id') ?? collect();
        $likes = $u?->likes()->visible()->cards()->orderByPivot('created_at', 'desc')->limit(12)->get() ?? collect();
        $history = $u?->history()->visible($u)->cards()->orderByPivot('updated_at', 'desc')->limit(12)->get() ?? collect();
        $genres = $likes->concat($history)->pluck('genre_id')->countBy()->sortDesc()->keys()->take(4);
        $picks = $base()->where(fn ($q) => $q->whereIn('artist_id', DB::table('artist_followers')->where('user_id', $u?->id)->select('artist_id'))->orWhereIn('genre_id', $genres)->orWhereIn('user_id', $follow))->latest('published_at')->limit(12)->get();
        $avoid = $history->isNotEmpty() ? $history : $trending;
        $avoidIds = $avoid->take(4)->pluck('id');
        $picks = $picks->concat($featured)->concat($trending)->concat($new)->unique('id')->sortBy(fn ($t) => $avoidIds->contains($t->id))->take(12)->values();
        $artists = Artist::listed()->whereHas('tracks', fn ($t) => $t->visible())->when($u, fn ($q) => $q->whereDoesntHave('followers', fn ($f) => $f->whereKey($u->id)))->withCount(['followers', 'tracks' => fn ($t) => $t->visible()])->orderByDesc('followers_count')->limit(16)->get();
        $friends = $base()->whereHas('likes', fn ($q) => $q->whereIn('users.id', $follow))->latest()->limit(12)->get();
        $albums = $this->lists()->visible()->where('type', 'album')->limit(12)->get();
        $mixes = $this->lists()->visible()->where('type', 'playlist')->withCount(['tracks as matches' => fn ($q) => $q->visible()->whereIn('genre_id', $genres)])->reorder()->orderByDesc('matches')->limit(12)->get();
        $radio = Genre::with(['tracks' => fn ($q) => $q->visible()->latest()->limit(1)])->whereHas('tracks', fn ($q) => $q->visible())->limit(12)->get();

        return view('home', compact('trending', 'featured', 'new', 'picks', 'artists', 'albums', 'mixes', 'radio', 'friends', 'history', 'likes'));
    }

    public function search(Request $r): View|JsonResponse
    {
        $r->validate(['q' => 'nullable|string|max:200', 'type' => 'nullable|string']);
        $key = Persian::key(mb_substr($r->string('q')->toString(), 0, 100));
        $term = '%'.str_replace(['%', '_'], ['', ''], $key).'%';
        $match = fn ($q) => $q->where('search_key', 'like', $term);
        $byArtist = fn ($q) => $q->where(fn ($q) => $q->where('search_key', 'like', $term)->orWhere('username', 'like', $term));
        $tracks = Track::visible()->cards()->where(fn ($q) => $q->where($match)->orWhereHas('artist', $match)->orWhereHas('credits', fn ($c) => $c->where('approved', true)->where($match))->orWhereHas('user', $byArtist)->orWhereHas('genre', $match)->orWhereHas('tags', $match))->latest('published_at');
        $users = User::active()->where($byArtist);
        $profiles = Artist::listed()->where($match);
        $lists = $this->lists()->visible()->where(fn ($q) => $q->where($match)->orWhereHas('album.artist', $match)->orWhereHas('user', $byArtist));
        if ($r->is('*/suggestions')) {
            return response()->json(collect()->concat($tracks->limit(5)->get()->map(fn ($t) => ['title' => $t->title.' · '.$t->performer()->name, 'url' => $t->url()]))->concat($profiles->limit(3)->get()->map(fn ($a) => ['title' => $a->name, 'url' => $a->url()]))->concat($users->limit(3)->get()->map(fn ($u) => ['title' => $u->name, 'url' => $u->url()]))->concat($lists->limit(3)->get()->map(fn ($p) => ['title' => $p->title, 'url' => $p->url()])));
        }
        $tabs = ['all' => 'همه', 'tracks' => 'آهنگ‌ها', 'artists' => 'هنرمندان', 'album' => 'آلبوم‌ها', 'playlist' => 'لیست‌های پخش'];
        $tab = $r->query('type', 'all');
        abort_unless(isset($tabs[$tab]), 404);
        $groups = [];
        foreach (['tracks' => $tracks, 'artists' => $profiles, 'members' => $users, 'album' => (clone $lists)->where('type', 'album'), 'playlist' => $lists->where('type', 'playlist')] as $type => $query) {
            if ($tab === 'all' || $type === $tab || ($tab === 'artists' && $type === 'members')) {
                $groups[$type] = $query->paginate($tab === 'all' ? 8 : 24, ['*'], $type)->withQueryString();
            }
        }

        return view('browse', ['title' => 'جستجو', 'tabs' => $tabs, 'tab' => $tab, 'groups' => $groups, 'path' => '/search?q='.rawurlencode($r->string('q')).'&type=']);
    }

    public function profile(string $username, string $tab = 'all'): View
    {
        $artist = User::active()->where('username', $username)->withCount(['followers', 'following', 'tracks' => fn ($q) => $q->visible()])->firstOrFail();
        $tabs = ['all' => 'همه', 'popular' => 'محبوب‌ترین‌ها', 'tracks' => 'آهنگ‌ها', 'albums' => 'آلبوم‌ها', 'playlists' => 'لیست‌های پخش', 'reposts' => 'بازنشرها', 'followers' => 'دنبال‌کنندگان', 'following' => 'دنبال‌شوندگان'];
        abort_unless(isset($tabs[$tab]), 404);
        $self = auth()->id() === $artist->id ? $artist : null;
        $tracks = $artist->tracks()->where(fn ($q) => $q->whereNull('artist_id')->orWhereHas('artist', fn ($a) => $a->where('personal_id', $artist->id)))->visible($self)->cards();
        $groups = [];
        foreach ($tab === 'all' ? ['tracks', 'albums', 'playlists', 'reposts'] : [$tab] as $type) {
            $q = match ($type) {
                'followers','following' => $artist->$type(),
                'albums','playlists' => $this->lists()->where('user_id', $artist->id)->where(fn ($q) => $q->doesntHave('album')->orWhereHas('album.artist', fn ($a) => $a->where('personal_id', $artist->id)))->visible($self)->where('type', $type === 'albums' ? 'album' : 'playlist'),
                'reposts' => $artist->reposts()->visible()->cards()->orderByPivot('created_at', 'desc'),
                'popular' => $tracks->orderByDesc('plays_count'),
                default => $tracks->latest('published_at')
            };
            $groups[$type] = $q->paginate(16, ['*'], $type)->withQueryString();
        }

        return view('browse', compact('artist', 'tabs', 'tab', 'groups') + ['path' => $artist->url().'/', 'title' => $artist->name]);
    }

    public function genre(Genre $genre): View
    {
        return view('browse', ['title' => $genre->name, 'groups' => ['tracks' => $genre->tracks()->visible()->cards()->latest()->paginate(24)]]);
    }

    public function library(Request $r, string $tab = 'all'): View
    {
        $u = $r->user();
        $tabs = ['all' => 'مرور کلی', 'likes' => 'پسندیده‌ها', 'playlists' => 'لیست‌های پخش', 'albums' => 'آلبوم‌ها', 'following' => 'دنبال‌شوندگان', 'history' => 'تاریخچه پخش'];
        abort_unless(isset($tabs[$tab]), 404);
        $groups = [];
        foreach ($tab === 'all' ? array_slice(array_keys($tabs), 1) : [$tab] as $type) {
            $q = match ($type) {
                'following' => $u->following(),
                'likes','history' => $u->$type()->visible($u)->cards()->orderByPivot('updated_at', 'desc'),
                default => $this->lists()->visible($u)->where('type', $type === 'albums' ? 'album' : 'playlist')->where(fn ($q) => $q->where('user_id', $u->id)->orWhereIn('id', DB::table('playlist_saves')->select('playlist_id')->where('user_id', $u->id)))
            };
            $groups[$type] = $q->paginate($tab === 'all' ? 8 : 24, ['*'], $type)->withQueryString();
        }

        if (in_array($tab, ['all', 'following'])) {
            $tabs['musicians'] = 'هنرمندان دنبال‌شده';
            $groups['musicians'] = Artist::listed()->whereHas('followers', fn ($f) => $f->whereKey($u->id))->paginate(24, ['*'], 'musicians')->withQueryString();
            unset($tabs['musicians']);
        }

        return view('browse', compact('groups', 'tabs', 'tab') + ['path' => '/library/', 'title' => 'کتابخانهٔ من']);
    }

    public function feed(Request $r): View
    {
        $ids = $r->user()->following()->pluck('users.id');
        $uploads = Track::visible()->where(fn ($q) => $q->whereIn('user_id', $ids)->orWhereIn('artist_id', DB::table('artist_followers')->where('user_id', $r->user()->id)->select('artist_id')))->selectRaw('id as track_id,user_id,published_at as event_at,0 as repost');
        $shares = DB::table('reposts')->whereIn('user_id', $ids)->whereIn('track_id', Track::visible()->select('id'))->selectRaw('track_id,user_id,created_at as event_at,1 as repost');
        $events = DB::query()->fromSub($uploads->toBase()->unionAll($shares), 'events')->orderByDesc('event_at')->orderByDesc('track_id')->orderByDesc('user_id')->orderByDesc('repost')->cursorPaginate(10);
        $tracks = Track::visible()->cards()->whereKey($events->pluck('track_id'))->get()->keyBy('id');
        $people = User::active()->whereKey($events->pluck('user_id'))->get()->keyBy('id');

        return view('feed', compact('events', 'tracks', 'people'));
    }

    public function studio(Request $r, string $tab = 'overview'): View
    {
        $u = $r->user();
        $days = (int) $r->query('days', 7);
        abort_unless(in_array($days, [0, 7, 30]), 404);
        $since = $days ? today()->subDays($days - 1) : null;
        $plays = Play::whereIn('track_id', $u->tracks()->select('id'))->when($since, fn ($q) => $q->where('created_at', '>=', $since));
        $daily = (clone $plays)->selectRaw('date(created_at) as day, count(*) as total')->groupBy('day')->orderBy('day')->pluck('total', 'day');
        $stats = ['پخش' => $daily->sum(), 'پسندها' => DB::table('likes')->whereIn('track_id', $u->tracks()->select('id'))->count(), 'بازنشر' => DB::table('reposts')->whereIn('track_id', $u->tracks()->select('id'))->count(), 'نظرات' => Comment::whereIn('track_id', $u->tracks()->select('id'))->count(), 'دنبال‌کننده' => $u->followers()->count()];
        $tracks = $u->tracks()->cards()->withCount(['plays as period' => fn ($q) => $q->when($since, fn ($q) => $q->where('created_at', '>=', $since))])->when($tab === 'stats', fn ($q) => $q->orderByDesc('period'))->latest('id')->paginate(20)->withQueryString();

        return view('studio', compact('tracks', 'stats', 'daily', 'tab', 'days'));
    }

    public function me(Request $r): JsonResponse
    {
        $u = $r->user();
        $ids = array_slice(array_map('intval', explode(',', (string) $r->query('queue', ''))), 0, 530);
        $available = Track::visible($u)->with('user')->whereKey($ids)->get()->map(fn ($t) => $t->card());

        return response()->json(['id' => $u?->id, 'available' => $available, 'liked' => $u?->likes()->visible()->pluck('tracks.id') ?? [], 'reposted' => $u?->reposts()->visible()->pluck('tracks.id') ?? [], 'following' => $u?->following()->pluck('users.id') ?? [], 'saved' => $u?->savedLists()->visible()->pluck('playlists.id') ?? [], 'lists' => $u?->playlists()->latest()->get(['id', 'slug', 'title']) ?? [], 'positions' => $u?->history()->visible($u)->orderByPivot('updated_at', 'desc')->limit(100)->pluck('listening_histories.position', 'tracks.id') ?? []])->header('Cache-Control', 'private, no-store');
    }
}
