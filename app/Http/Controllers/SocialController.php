<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Report;
use App\Models\Track;
use App\Models\User;
use App\Notifications\Activity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SocialController extends Controller
{
    private function notice(User $target, string $text, string $link): void
    {
        if ($target->id !== auth()->id()) {
            $target->notify(new Activity(auth()->user()->name.' '.$text, $link));
        }
    }

    public function react(Request $r, Track $track): JsonResponse
    {
        Gate::authorize('view', $track);
        abort_if($track->visibility !== 'public', 403);
        $like = $r->is('*/like');
        $rel = $like ? $r->user()->likes() : $r->user()->reposts();
        if ($r->isMethod('put')) {
            if ($rel->syncWithoutDetaching([$track->id])['attached']) {
                $this->notice($track->user, 'آهنگ «'.$track->title.'» را '.($like ? 'پسندید.' : 'بازنشر کرد.'), $track->url());
            }
        } else {
            $rel->detach($track->id);
        }

        return response()->json(['count' => $like ? $track->likes()->count() : $track->reposts()->count()]);
    }

    public function follow(Request $r, User $user): JsonResponse
    {
        abort_unless($user->status === 'active' && $user->id !== auth()->id(), 422);
        $rel = $r->user()->following();
        if ($r->isMethod('put')) {
            if ($rel->syncWithoutDetaching([$user->id])['attached']) {
                $this->notice($user, 'شما را دنبال کرد.', $r->user()->url());
            }
        } else {
            $rel->detach($user->id);
        }

        return response()->json(['count' => $user->followers()->count()]);
    }

    public function comment(Request $r, Track $track): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $track);
        abort_unless($track->visibility === 'public', 403);
        $data = $r->validate(['body' => 'required|string|max:1000', 'at_ms' => 'nullable|integer|min:0|max:'.$track->duration_ms, 'parent_id' => 'nullable|integer']);
        $parent = $r->filled('parent_id') ? $track->comments()->whereNull('parent_id')->findOrFail($r->parent_id) : null;
        $comment = $track->comments()->create($data + ['user_id' => auth()->id()]);
        $link = $track->url().'#comment-'.$comment->id;
        $this->notice($track->user, 'برای آهنگ شما نظر نوشت.', $link);
        if ($parent && $parent->user_id !== $track->user_id) {
            $this->notice($parent->user, 'به نظر شما پاسخ داد.', $link);
        }

        return $r->expectsJson() ? response()->json($comment, 201) : back();
    }

    public function change(Request $r, Comment $comment): JsonResponse|RedirectResponse
    {
        $remove = $r->isMethod('delete');
        Gate::authorize($remove ? 'delete' : 'update', $comment);
        if ($remove) {
            $comment->delete();
        } else {
            Gate::authorize('view', $comment->track);
            $comment->update($r->validate(['body' => 'required|string|max:1000']));
        }

        return $r->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function report(Request $r): JsonResponse|RedirectResponse
    {
        $data = $r->validate(['target_type' => 'required|in:track,comment,user', 'target_id' => 'required|integer', 'reason' => 'required|string|max:1000']);
        $target = match ($data['target_type']) {
            'track' => Track::visible(),'comment' => Comment::whereHas('track', fn ($t) => $t->visible())->whereHas('user', fn ($u) => $u->active()),'user' => User::active()
        };
        $target->findOrFail($data['target_id']);
        Report::create($data + ['user_id' => auth()->id()]);

        return $r->expectsJson() ? response()->json(['ok' => true], 201) : back()->with('status', 'گزارش ثبت شد.');
    }

    public function alerts(Request $r): JsonResponse|View
    {
        $u = $r->user();
        if ($r->is('*/recent')) {
            return response()->json(['unread' => $u->unreadNotifications()->count(), 'items' => $u->notifications()->limit(6)->get(['id', 'data', 'read_at'])]);
        }

        return view('alerts', ['items' => $u->notifications()->paginate(25)]);
    }

    public function read(Request $r): JsonResponse|RedirectResponse
    {
        $r->validate(['id' => 'nullable|uuid']);
        $r->user()->unreadNotifications()->when($r->id, fn ($q) => $q->whereKey($r->id))->update(['read_at' => now()]);

        return $r->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function clear(Request $r, ?Track $track = null): RedirectResponse
    {
        $r->user()->history()->detach($track?->id);

        return back();
    }
}
