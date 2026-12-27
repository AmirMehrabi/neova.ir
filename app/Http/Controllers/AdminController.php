<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessTrack;
use App\Models\Comment;
use App\Models\Genre;
use App\Models\Play;
use App\Models\Playlist;
use App\Models\Report;
use App\Models\Track;
use App\Models\User;
use App\Notifications\Activity;
use App\Support\Persian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminController extends Controller
{
    public function preview(Report $report): BinaryFileResponse
    {
        abort_unless($report->action === 'pending' && $report->target_type === 'track', 404);
        $track = Track::where('processing_status', 'ready')->findOrFail($report->target_id);
        $file = $track->stream_audio_path;
        abort_unless($file && Storage::disk('local')->exists($file), 404);

        return response()->file(Storage::disk('local')->path($file), ['Content-Type' => 'audio/mpeg', 'Cache-Control' => 'private, no-store', 'Accept-Ranges' => 'bytes'])->setPrivate();
    }

    public function index(Request $r, string $tab = 'overview'): View
    {
        $tabs = ['overview' => 'نمای کلی', 'history' => 'سوابق مدیریت', 'albums' => 'آلبوم‌ها', 'users' => 'کاربران', 'tracks' => 'آهنگ‌ها', 'comments' => 'نظرات', 'reports' => 'گزارش‌ها', 'genres' => 'سبک‌ها', 'featured' => 'منتخب نوا', 'jobs' => 'پردازش ناموفق'];
        abort_unless(isset($tabs[$tab]), 404);
        $r->validate(['q' => 'nullable|string|max:150']);
        $term = '%'.Persian::key($r->q).'%';
        $featured = in_array($tab, ['tracks', 'featured']) ? DB::table('featured_tracks')->pluck('track_id') : collect();
        $items = match ($tab) {
            'users' => User::when($r->q, fn ($q) => $q->where(fn ($user) => $user->where('search_key', 'like', $term)->orWhere('username', 'like', '%'.$r->q.'%')->orWhere('email', $r->q))),
            'tracks','featured','jobs' => Track::with(['user', 'releases'])->when($r->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('search_key', 'like', $term)->orWhereHas('artist', fn ($a) => $a->where('search_key', 'like', $term))->orWhereHas('releases', fn ($a) => $a->where('playlists.search_key', 'like', $term))))
                ->when($r->filled('album'), fn ($q) => $q->whereHas('releases', fn ($a) => $a->where('playlists.id', $r->integer('album'))))
                ->when($r->input('type') === 'single', fn ($q) => $q->doesntHave('releases'))
                ->when($r->input('type') === 'album', fn ($q) => $q->has('releases'))
                ->when($tab === 'jobs', fn ($q) => $q->where('processing_status', 'failed'))->when($tab === 'featured', fn ($q) => $q->whereIn('id', $featured)),
            'albums' => Playlist::whereHas('album')->withCount('tracks')->when($r->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('search_key', 'like', $term)->orWhereHas('album.artist', fn ($a) => $a->where('search_key', 'like', $term)))),
            'comments' => Comment::with('user', 'track')->when($r->filled('q'), fn ($q) => $q->where('body', 'like', '%'.$r->q.'%')),
            'reports' => Report::when($r->input('state') === 'pending', fn ($q) => $q->where('action', 'pending')),'genres' => Genre::query(),default => DB::table('moderation_actions')
        };
        if ($r->filled('target') && $tab !== 'overview') {
            $items->where('id', $r->integer('target'));
        }
        $items = $items->latest('id')->paginate($tab === 'overview' ? 5 : 20)->withQueryString();
        $queues = $tab === 'overview' ? [
            ['revisions', 'پیشنهادهای ویرایش', DB::table('metadata_revisions')->where('state', 'pending')->count(), 'sliders-vertical'],
            ['submissions?state=pending', 'مشارکت‌های جدید', DB::table('upload_sessions')->where('state', 'pending')->count(), 'upload'],
            ['reports?state=pending', 'گزارش‌های باز', Report::where('action', 'pending')->count(), 'bell'],
            ['jobs', 'پردازش ناموفق', Track::where('processing_status', 'failed')->count(), 'refresh-cw'],
            ['ownership', 'درخواست‌های مالکیت', DB::table('artist_claims')->count(), 'badge-check'],
        ] : [];
        $stats = $tab === 'overview' ? ['کاربران' => User::count(), 'آهنگ‌ها' => Track::count(), 'پخش' => Play::count(), 'آلبوم‌ها' => Playlist::whereHas('album')->count()] : [];

        return view('admin', compact('tabs', 'tab', 'items', 'stats', 'featured', 'queues'));
    }

    public function action(Request $r): RedirectResponse
    {
        $data = $r->validate(['action' => 'required|in:suspend,restore,badge,unbadge,hide,show,feature,unfeature,retry,remove,resolve,dismiss,genre,rename,delete', 'reason' => 'required|string|max:500', 'id' => 'nullable|integer', 'name' => 'nullable|required_if:action,genre,rename|string|max:60|unique:genres,name']);
        $action = $data['action'];
        $id = $r->integer('id');
        $target = null;
        DB::transaction(function () use ($r, $action, $id, &$target) {
            switch ($action) {
                case 'suspend':case 'restore':case 'badge':case 'unbadge':
                    $target = User::findOrFail($id);
                    abort_if($target->role === 'admin', 403);
                    if (in_array($action, ['suspend', 'restore'])) {
                        $target->status = $action === 'suspend' ? 'suspended' : 'active';
                        $target->setRememberToken(str()->random(60));
                        DB::table('sessions')->where('user_id', $id)->delete();
                    } else {
                        $target->is_verified_artist = $action === 'badge';
                    }$target->save();
                    break;
                case 'hide':case 'show':case 'feature':case 'unfeature':case 'retry':
                    $target = Track::findOrFail($id);
                    if ($action === 'retry') {
                        abort_unless($target->processing_status === 'failed', 409);
                        $target->update(['processing_status' => 'pending']);
                        ProcessTrack::dispatch($id)->afterCommit();
                    } elseif ($action === 'feature') {
                        abort_unless(Track::visible()->whereKey($id)->exists(), 422);
                        DB::table('featured_tracks')->insertOrIgnore(['track_id' => $id, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
                    } elseif ($action === 'unfeature') {
                        DB::table('featured_tracks')->where('track_id', $id)->delete();
                    } else {
                        $target->update(['hidden' => $action === 'hide']);
                    }break;
                case 'remove':$target = Comment::findOrFail($id);
                    $target->delete();
                    break;
                case 'resolve':case 'dismiss':$target = Report::findOrFail($id);
                    $target->update(['action' => $action]);
                    break;
                case 'genre':$target = Genre::create(['name' => $r->name]);
                    break;
                case 'rename':$target = Genre::findOrFail($id);
                    $target->update(['name' => $r->name]);
                    break;
                case 'delete':$target = Genre::findOrFail($id);
                    abort_if($target->tracks()->withTrashed()->exists(), 422);
                    $target->delete();
                    break;
            }
            DB::table('moderation_actions')->insert(['target_type' => strtolower(class_basename($target)), 'target_id' => $target->id, 'user_id' => auth()->id(), 'reason' => $r->reason, 'action' => $action, 'created_at' => now(), 'updated_at' => now()]);
            $recipient = $target instanceof User ? $target : User::find($target->user_id);
            $recipient?->notify(new Activity('پیام مدیریت نوا · '.$r->reason, '/notifications'));
        });
        Track::invalidate();

        return back()->with('status', 'عملیات ثبت شد.');
    }
}
