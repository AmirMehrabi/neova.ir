<?php

namespace App\Http\Controllers;

use App\Jobs\PrepareReleaseTrack;
use App\Models\Artist;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Track;
use App\Models\User;
use App\Notifications\Activity;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReleaseController extends Controller
{
    private function session(int $id, bool $lock = false): object
    {
        $query = DB::table('upload_sessions')->where('id', $id);
        if ($lock) {
            $query->lockForUpdate();
        }
        $session = $query->first();
        abort_unless($session && ($session->user_id === auth()->id() || (auth()->user()->can('admin') && $session->contribution && $session->state !== 'draft')), 404);

        return $session;
    }

    public function index(Request $request): View
    {
        $admin = $request->is('admin/*');
        $items = DB::table('upload_sessions as s')->join('users', 'users.id', '=', 's.user_id')
            ->select('s.*', 'users.username')
            ->when($admin, fn ($q) => $q->where('contribution', true)->where('state', '!=', 'draft'), fn ($q) => $q->where('user_id', auth()->id()))
            ->when($request->filled('state'), fn ($q) => $q->where('state', $request->string('state')->toString()))
            ->orderByRaw("case when state='pending' then 0 else 1 end")->latest('s.updated_at')->paginate(30)->withQueryString();

        return view('submissions', compact('admin', 'items'));
    }

    public function editor(Request $request, ?int $release = null): View
    {
        $session = $release ? $this->session($release) : null;
        $files = $release ? DB::table('upload_files')->where('session_id', $release)->get(['id', 'name', 'size', 'metadata', 'cover', 'failed', 'duration_ms'])->map(function ($file) {
            $file->metadata = json_decode($file->metadata ?? 'null', true);
            $file->cover = (bool) $file->cover;

            return $file;
        }) : [];
        $reviews = $release ? DB::table('submission_reviews')->where('session_id', $release)->latest('id')->get() : [];
        $artists = Artist::listed()->orderBy('name')->get(['id', 'name', 'slug']);
        $managed = Artist::choices($request->user())->pluck('id');
        $genres = Genre::orderBy('name')->get();
        $owner = $session ? User::withTrashed()->findOrFail($session->user_id) : $request->user();
        $history = $session && $request->user()->can('admin')
            ? DB::table('upload_sessions')->where('user_id', $owner->id)->where('contribution', true)->whereIn('state', ['published', 'rejected'])->selectRaw('state, count(*) as total')->groupBy('state')->pluck('total', 'state')
            : [];
        $editable = ! $session || $this->editable($session);
        $album = $request->filled('album') ? Playlist::where('visibility', 'private')->whereHas('album', fn ($q) => $q->whereIn('artist_id', $managed))->findOrFail($request->integer('album')) : null;

        return view('release', compact('session', 'files', 'reviews', 'artists', 'managed', 'genres', 'owner', 'album', 'history', 'editable'));
    }

    public function create(): array
    {
        return ['id' => DB::table('upload_sessions')->insertGetId(['user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now(), 'expires_at' => now()->addDay()])];
    }

    private function editable(object $session): bool
    {
        return ($session->user_id === auth()->id() && in_array($session->state, ['draft', 'changes', 'failed']))
            || ($session->state === 'pending' && auth()->user()->can('admin'));
    }

    public function stage(Request $request, int $release): array
    {
        $session = $this->session($release);
        abort_unless($this->editable($session), 403);
        $audio = $request->hasFile('audio');
        $file = $request->file($audio ? 'audio' : 'artwork');
        $info = $cover = $path = $hash = null;
        if ($audio) {
            abort_if($session->state === 'pending', 403);
            $request->validate(['audio' => 'required|file|extensions:wav,flac,ogg,m4a,mp3|max:'.config('neova.audio_mb') * 1024 .'|mimetypes:audio/mpeg,audio/x-wav,audio/wav,audio/flac,audio/x-flac,audio/ogg,application/ogg,audio/mp4,video/mp4,audio/x-m4a']);
            $info = Media::inspect($file, $request->user());
            abort_unless($info['seconds'] <= config('neova.seconds'), 422);
            $hash = hash_file('sha256', $file->path());
            $info['duplicate'] = $info['duplicate'] || Track::visible()->where('checksum', $hash)->exists() ||
                DB::table('upload_files')->join('upload_sessions', 'upload_sessions.id', '=', 'session_id')->where('checksum', $hash)->whereIn('state', ['pending', 'processing'])->exists();
            if ($info['cover']) {
                $cover = Media::image($info['cover']);
            }
            unset($info['cover']);
            $path = $file->store('originals', 'local');
            abort_unless($path, 500);
        } else {
            $request->validate(['artwork' => ['required', ...Media::imageRules()]]);
            $cover = Media::image($file);
        }
        $id = DB::table('upload_files')->insertGetId(['session_id' => $release, 'name' => mb_substr($file->getClientOriginalName(), 0, 250), 'size' => $file->getSize(), 'mime' => $file->getMimeType(), 'checksum' => $hash, 'path' => $path, 'cover' => $cover, 'metadata' => $info ? json_encode($info) : null]);

        return ['id' => $id, 'metadata' => $info, 'cover' => (bool) $cover];
    }

    public function preview(int $release, int $file, string $kind): BinaryFileResponse
    {
        $this->session($release);
        $item = DB::table('upload_files')->where('session_id', $release)->find($file);
        abort_unless(in_array($kind, ['audio', 'cover']), 404);
        $image = $kind === 'cover';
        abort_unless($item && ($image ? $item->cover : $item->path), 404);
        $path = $image ? 'images/'.$item->cover : $item->path;

        return response()->file(Storage::disk('local')->path($path), ['Content-Type' => $image ? 'image/webp' : $item->mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'])->setPrivate();
    }

    public function status(int $release): array
    {
        $session = $this->session($release);

        return ['state' => $session->state, 'destination' => $session->destination, 'ready' => DB::table('upload_files')->where('session_id', $release)->whereNotNull('duration_ms')->pluck('id')];
    }

    public function save(Request $request, int $release): array
    {
        return DB::transaction(function () use ($request, $release) {
            $session = $this->session($release, true);
            $action = $request->validate(['action' => 'required|in:auto,draft,publish,submit,approve,reject,changes,duplicate,withdraw'])['action'];
            $review = in_array($action, ['approve', 'reject', 'changes', 'duplicate']);
            if ($review) {
                abort_unless($session->state === 'pending' && auth()->user()->can('admin'), 403);
                $reason = $request->validate(['reason' => ($action === 'approve' ? 'nullable' : 'required').'|string|max:1500']);
                DB::table('submission_reviews')->insert($reason + ['decision' => $action, 'session_id' => $release, 'reviewer_id' => auth()->id(), 'created_at' => now()]);
            } elseif ($action === 'withdraw') {
                abort_unless($session->state === 'pending' && auth()->id() === $session->user_id, 403);
            } else {
                abort_unless($session->user_id === auth()->id() && $this->editable($session) && $session->state !== 'pending', 403);
            }
            $update = ['updated_at' => now()];
            if (in_array($action, ['reject', 'duplicate', 'changes', 'withdraw'])) {
                $state = match ($action) {
                    'withdraw' => 'draft','changes' => 'changes',default => 'rejected'
                };
            } else {
                $draft = in_array($action, ['auto', 'draft']);
                $payload = $this->payload($request, $release, $draft);
                if (! $draft) {
                    abort_if(! empty($payload['private']) && ($action !== 'publish' || $payload['format'] !== 'single'), 422);
                    if (! $review) {
                        $request->validate(['rights' => 'accepted']);
                    }
                    if ($action === 'publish') {
                        abort_if($payload['contribution'], 403);
                        $artist = Artist::resolveFor($request->user(), $payload['artist_id'] ?? null);
                        $payload['artist_id'] = $artist->id;
                        if (! empty($payload['existing'])) {
                            $album = Playlist::where('visibility', 'private')->findOrFail($payload['existing']);
                            abort_unless($album->album?->artist_id === $artist->id && $payload['format'] !== 'single', 403);
                        }
                    } else {
                        abort_unless($payload['contribution'] && empty($payload['existing']), 422);
                        if (! $review) {
                            if (! empty($payload['artist_id'])) {
                                abort_unless(Artist::listed()->whereKey($payload['artist_id'])->exists(), 422);
                            }
                            $request->validate(['source' => 'required|string|max:1500'], ['source.required' => 'منبع اثر و اطلاعات مجوز را وارد کنید.']);
                            abort_if(DB::table('upload_sessions')->where('user_id', auth()->id())->where('state', 'pending')->count() >= 10, 429, 'حداکثر ۱۰ مشارکت در انتظار بررسی مجاز است.');
                        } else {
                            $old = json_decode($session->payload, true);
                            $payload['source'] = $old['source'];
                            abort_unless(collect($payload['rows'])->pluck('id')->sort()->values()->all() === collect($old['rows'])->pluck('id')->sort()->values()->all(), 422);
                        }
                        if (empty($payload['artist_id'])) {
                            $request->validate(['suggestion' => 'required|string|max:100'], ['suggestion.required' => 'هنرمند را انتخاب کنید یا نام هنرمند جدید را وارد کنید.']);
                        }
                    }
                }
                $state = $draft ? ($action === 'auto' && $session->state === 'changes' ? 'changes' : 'draft') : ($action === 'submit' ? 'pending' : 'processing');
                $update += ['payload' => json_encode($payload), 'contribution' => $payload['contribution']];
                if ($state === 'processing') {
                    DB::table('upload_files')->where('session_id', $release)->update(['failed' => false]);
                    PrepareReleaseTrack::dispatch($release)->afterCommit();
                }
            }
            if (in_array($action, ['draft', 'publish', 'submit', 'approve'])) {
                $used = array_filter([...array_column($payload['rows'], 'id'), ...array_column($payload['rows'], 'coverId'), $payload['coverId'] ?? null]);
                DB::table('upload_files')->where('session_id', $release)->whereNotIn('id', $used)->delete();
            }
            if ($action !== 'auto') {
                $update['expires_at'] = null;
            } elseif ($session->expires_at) {
                $update['expires_at'] = now()->addDay();
            }
            DB::table('upload_sessions')->where('id', $release)->update($update + ['state' => $state]);
            if ($state === 'pending') {
                foreach (User::active()->where('role', 'admin')->get() as $admin) {
                    $admin->notify(new Activity('مشارکت جدید برای بررسی', '/studio/releases/'.$release));
                }
            }
            if ($review) {
                $message = match ($state) {
                    'processing' => 'مشارکت تأیید شد','changes' => 'مشارکت نیاز به اصلاح دارد',default => 'مشارکت رد شد'
                };
                User::findOrFail($session->user_id)->notify(new Activity($message.' '.($reason['reason'] ?? ''), '/studio/releases/'.$release));
            }

            return ['state' => $state];
        });
    }

    private function payload(Request $request, int $release, bool $draft): array
    {
        $required = $draft ? 'nullable' : 'required';
        $rules = [
            'format' => 'required|in:single,album,ep,compilation,live,remix',
            'contribution' => 'required|boolean',
            'artist_id' => 'nullable|integer|exists:artists,id',
            'existing' => 'nullable|integer',
            'suggestion' => 'nullable|string|max:100',
            'source' => 'nullable|string|max:1500',
            'title' => ($request->input('format') === 'single' ? 'nullable' : $required).'|string|max:150',
            'date' => 'nullable|date_format:Y-m-d',
            'label' => 'nullable|string|max:150',
            'description' => 'nullable|string|max:4000',
            'coverId' => 'nullable|integer',
            'rows' => 'present|array|list|max:30'.($draft ? '' : '|min:1'),
            'rows.*.id' => 'required|integer|distinct',
            'rows.*.coverId' => 'nullable|integer',
            'rows.*.title' => $required.'|string|max:150',
            'rows.*.genre_id' => $required.'|integer|exists:genres,id',
            'rows.*.description' => 'nullable|string|max:5000',
            'rows.*.disc' => 'required|integer|min:1|max:999',
            'rows.*.number' => 'required|integer|min:1|max:999',
            'rows.*.tags' => 'nullable|string|max:500',
            'rows.*.credits' => 'nullable|array|max:30',
            'rows.*.credits.*.artist' => 'required|integer|exists:artists,id',
            'rows.*.credits.*.credit' => 'required|in:featured,producer,composer,lyrics',
            'private' => 'sometimes|boolean',
        ];
        foreach (array_keys(Track::FILE_FIELDS) as $field) {
            $rules['rows.*.'.$field] = 'nullable|string|max:255';
        }
        $data = $request->validate($rules, [
            'rows.*.genre_id.required' => 'سبک آهنگ شماره :position را انتخاب کنید.',
            'rows.*.title.required' => 'عنوان آهنگ شماره :position را وارد کنید.',
            'title.required' => 'نام آلبوم را وارد کنید.',
        ]);
        abort_if(! $draft && $data['format'] === 'single' && count($data['rows']) !== 1, 422);
        $files = DB::table('upload_files')->where('session_id', $release)->get()->keyBy('id');
        foreach ($data['rows'] as $row) {
            abort_unless($files->get($row['id'])?->path, 422);
            $tags = collect(preg_split('/[,،#]/u', $row['tags'] ?? ''))->map(fn ($tag) => trim($tag))->filter()->unique();
            abort_if($tags->count() > config('neova.tags') || $tags->contains(fn ($tag) => mb_strlen($tag) > 40), 422, 'تعداد یا طول برچسب‌ها بیش از حد مجاز است.');
        }
        foreach (array_filter([...array_column($data['rows'], 'coverId'), $data['coverId'] ?? null]) as $id) {
            abort_unless($files->get($id)?->cover, 422);
        }

        return $data;
    }
}
