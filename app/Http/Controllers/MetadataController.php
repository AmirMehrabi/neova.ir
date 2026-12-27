<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Track;
use App\Models\User;
use App\Notifications\Activity;
use App\Support\Metadata;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MetadataController extends Controller
{
    private function item(string $kind, int $id, bool $lock = false): Track|Playlist|null
    {
        $query = $kind === 'track' ? Track::query() : Playlist::whereHas('album');
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->find($id);
    }

    private function access(Track|Playlist $item): bool
    {
        $direct = auth()->user()->can('update', $item);
        abort_unless($direct || $item::visible()->whereKey($item)->exists(), 404);

        return $direct;
    }

    public function edit(string $kind, int $id): View
    {
        $item = $this->item($kind, $id);
        abort_unless($item, 404);
        $direct = $this->access($item);
        $values = array_intersect_key(Metadata::values($item), Metadata::rules($item, $direct));
        $genres = Genre::orderBy('name')->get();

        return view('metadata', compact('item', 'values', 'direct', 'kind', 'genres'));
    }

    public function store(Request $request, string $kind, int $id): RedirectResponse
    {
        return DB::transaction(function () use ($request, $kind, $id) {
            $item = $this->item($kind, $id, true);
            abort_unless($item, 404);
            $direct = $this->access($item);
            $rules = Metadata::rules($item, $direct);
            $original = array_intersect_key(Metadata::values($item), $rules);
            $request->validate(['summary' => 'required|string|max:700', 'version' => 'required|string']);
            if ($request->version !== hash('sha256', json_encode($original))) {
                throw ValidationException::withMessages(['version' => 'اطلاعات تغییر کرده است. صفحه را دوباره باز کنید و تغییرات را مقایسه کنید.']);
            }
            $values = Metadata::normalize($request->validate($rules));
            $revision = Metadata::record($item, $original, $values, $request->summary, $direct ? 'direct' : 'pending');
            if (! $revision) {
                throw ValidationException::withMessages(['title' => 'تغییری ثبت نشده است.']);
            }
            if ($direct) {
                Metadata::apply($item, $values);

                return redirect($request->user()->can('admin') ? '/admin/revisions/'.$revision : $item->url())->with('status', 'اطلاعات ذخیره شد.');
            }

            return redirect('/studio/edits')->with('status', 'پیشنهاد شما برای بررسی ارسال شد.');
        });
    }

    public function index(Request $request, ?int $revision = null): View
    {
        $admin = $request->is('admin/*');
        $state = $request->input('state', $admin ? 'pending' : 'all');
        $query = DB::table('metadata_revisions as r')->join('users as u', 'u.id', '=', 'r.author_id')->leftJoin('users as reviewer', 'reviewer.id', '=', 'r.reviewer_id')
            ->select('r.*', 'u.username', 'reviewer.username as reviewer')
            ->when(! $admin, fn ($q) => $q->where('author_id', auth()->id()))
            ->when($revision, fn ($q) => $q->where('r.id', $revision));
        if (! $revision) {
            if ($state !== 'all') {
                $query->where('state', $state);
            }
            if ($request->filled('item')) {
                $query->where('kind', $request->input('kind'))->where('item_id', $request->integer('item'));
            }
            if ($request->filled('q')) {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(fn ($q) => $q->where('r.title', 'like', $term)->orWhere('u.username', 'like', $term));
            }
        }
        $items = $query->latest('r.id')->paginate(15)->withQueryString();
        $current = null;
        if ($revision) {
            $row = $items->first();
            abort_unless($row, 404);
            $item = $this->item($row->kind, $row->item_id);
            $current = $item ? Metadata::values($item) : null;
        }
        $genres = Genre::pluck('name', 'id');

        return view('revisions', compact('admin', 'items', 'genres', 'state', 'revision', 'current'));
    }

    public function decide(Request $request, int $revision): RedirectResponse
    {
        $data = $request->validate(['decision' => 'required|in:approve,reject,revert', 'feedback' => 'required|string|max:700']);
        DB::transaction(function () use ($data, $revision) {
            $row = DB::table('metadata_revisions')->lockForUpdate()->find($revision);
            abort_unless($row, 404);
            $undo = $data['decision'] === 'revert';
            abort_unless($undo ? in_array($row->state, ['approved', 'direct', 'reverted']) : $row->state === 'pending', 409);
            if ($data['decision'] !== 'reject') {
                $item = $this->item($row->kind, $row->item_id, true);
                abort_unless($item, 404);
                $original = json_decode($row->original, true);
                $changes = json_decode($row->changes, true);
                if ($undo) {
                    [$original,$changes] = [$changes, $original];
                }
                $current = Metadata::values($item);
                foreach ($original as $key => $value) {
                    if ((string) $current[$key] !== (string) $value) {
                        throw ValidationException::withMessages(['decision' => 'اطلاعات این فیلد تغییر کرده است. نسخه فعلی را بررسی کنید.']);
                    }
                }
                validator($changes, Metadata::rules($item, true))->validate();
                if ($undo) {
                    Metadata::record($item, $current, $changes, 'بازگردانی نسخه '.$revision.' · '.$data['feedback'], 'reverted');
                }
                Metadata::apply($item, $changes);
            }
            if (! $undo) {
                $approved = $data['decision'] === 'approve';
                DB::table('metadata_revisions')->where('id', $revision)->update(['state' => $approved ? 'approved' : 'rejected', 'reviewer_id' => auth()->id(), 'reviewed_at' => now(), 'feedback' => $data['feedback']]);
                User::find($row->author_id)?->notify(new Activity(($approved ? 'تأیید' : 'رد').' پیشنهاد ویرایش «'.$row->title.'»','/studio/edits'));
            }
        });

        return redirect($data['decision'] === 'revert' ? '/admin/revisions?state=all' : '/admin/revisions')->with('status','تصمیم ثبت شد.');
    }
}
