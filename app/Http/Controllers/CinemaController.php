<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CinemaController extends Controller
{
    public function page(Request $request): View
    {
        $film = $request->route('film') === null ? null : (int) $request->route('film');
        $author = $request->route('author') ? User::select('name', 'id')->findOrFail($request->route('author')) : null;
        $user = $request->user();
        $following = $user ? DB::table('follows')->where('user_id', $user->id)->pluck('author_id') : collect();
        $staff = in_array($user?->role, ['admin', 'moderator'], true);
        $admin = $user?->role === 'admin';
        $screen = $request->path();
        abort_if($screen === 'staff' && ! $staff, 403);
        $entries = $user ? DB::table('entries')->where('user_id', $user->id)->orderByDesc('watched')->get() : [];
        $lists = $user ? DB::table('playlists')->where('user_id', $user->id)->latest('id')->get()->map(fn (object $list): array => ['key' => $list->id, 'title' => $list->title, 'ids' => json_decode($list->films)]) : [];
        $reviews = DB::table('entries')->join('users', 'users.id', '=', 'entries.user_id')->whereNotNull('review')
            ->when($author, fn ($query) => $query->where('user_id', $author->id))->when($film !== null, fn ($query) => $query->where('film', $film))->latest('published')
            ->select('film as id', 'user_id', 'users.name as user', 'rating', 'review as body');
        $members = $screen === 'staff' && $admin ? User::select('id', 'name', 'email', 'role')->paginate(20) : [];
        $queue = $screen === 'staff' ? $reviews->paginate(20, ['*'], 'reviews') : [];
        $feed = $screen === '/' && $following->isNotEmpty() ? (clone $reviews)->whereIn('user_id', $following)->limit(12)->get() : [];
        $editorial = [];
        if ($screen === '/' || $screen === 'login' || $film !== null) {
            $editorial = (clone $reviews)->where('users.role', 'admin')->limit(12)->get();
            $reviews->where('users.role', '!=', 'admin');
        }

        $state = ['isEditor' => $admin, 'editorial' => $editorial, 'feed' => $feed, 'screen' => $screen, 'selected' => $film, 'name' => $user?->name, 'entries' => $entries, 'personal' => $lists, 'community' => $screen === 'staff' ? [] : $reviews->limit(30)->get(), 'today' => now('Asia/Tehran')->toDateString(), 'stats' => DB::table('entries')->groupBy('film')->selectRaw('film,avg(rating) as score,count(rating) as votes,count(watched) as views,sum(favorite) as likes,count(review) as comments')->get()];

        return view('welcome', compact('author', 'following', 'state', 'staff', 'admin', 'members', 'queue', 'screen', 'film'));
    }

    public function follow(Request $request, User $author): RedirectResponse
    {
        abort_if($author->is($request->user()), 403);
        $key = ['user_id' => $request->user()->id, 'author_id' => $author->id];
        if ($request->boolean('follow')) {
            DB::table('follows')->insertOrIgnore($key);
        } else {
            DB::table('follows')->where($key)->delete();
        }

        return back();
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower((string) $request->string('email'))]);
        $data = $request->validate(['name' => 'required|string|max:40', 'email' => 'required|email|max:254|unique:users', 'password' => 'required|string|min:10|max:72|confirmed'], ['email.unique' => 'این ایمیل قبلاً ثبت شده است.', 'password.confirmed' => 'تکرار رمز یکسان نیست.', 'password.min' => 'رمز باید حداقل ۱۰ نویسه باشد.']);
        Auth::login(User::create($data));
        $request->session()->regenerate();

        return redirect()->intended(preg_match('~^/(films|members)/\d+$~D', (string) $request->string('return')) ? $request->input('return') : '/');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $data['email'] = strtolower($data['email']);
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'ایمیل یا رمز عبور درست نیست.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(preg_match('~^/(films|members)/\d+$~D', (string) $request->string('return')) ? $request->input('return') : '/');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function entry(Request $request, int $film): object
    {
        $fields = $request->validate(['saved' => 'sometimes|boolean', 'favorite' => 'sometimes|boolean', 'watched' => 'sometimes|nullable|date_format:Y-m-d|before_or_equal:'.now('Asia/Tehran')->toDateString(), 'rating' => 'sometimes|nullable|numeric|min:0.5|max:5|multiple_of:0.5', 'review' => 'sometimes|nullable|string|max:3000']);
        abort_unless(count($fields) === 1, 422);
        $key = ['user_id' => $request->user()->id, 'film' => $film];

        return DB::transaction(function () use ($key, $fields): object {
            $row = DB::table('entries')->where($key);
            $current = $row->lockForUpdate()->first();
            if (array_key_exists('review', $fields)) {
                $fields['published'] = $fields['review'] ? now() : null;
            }
            if ((! $current?->watched) && (isset($fields['rating']) || isset($fields['review']))) {
                $fields['watched'] = $current?->watched ?? now('Asia/Tehran')->toDateString();
            }
            if (array_key_exists('watched', $fields)) {
                if ($fields['watched']) {
                    $fields['saved'] = false;
                } else {
                    $fields += ['rating' => null, 'review' => null, 'published' => null];
                }
            }
            DB::table('entries')->upsert([$key + $fields], ['user_id', 'film'], array_keys($fields));

            return response()->json($row->first());
        });
    }

    public function playlist(Request $request): RedirectResponse
    {
        $data = $request->validate(['key' => 'nullable|integer|min:1', 'title' => 'required|string|max:70', 'films' => 'required|array|min:1|max:12', 'films.*' => 'integer|between:0,11|distinct']);
        $values = ['title' => $data['title'], 'films' => json_encode(array_values(array_map('intval', $data['films'])))];
        if (isset($data['key'])) {
            $list = DB::table('playlists')->where(['user_id' => $request->user()->id, 'id' => $data['key']]);
            abort_unless($list->exists(), 404);
            $list->update($values);
        } else {
            DB::table('playlists')->insert(['user_id' => $request->user()->id] + $values);
        }

        return redirect('/library#lists');
    }

    public function removeList(Request $request, int $id): RedirectResponse
    {
        abort_unless(DB::table('playlists')->where(['user_id' => $request->user()->id, 'id' => $id])->delete(), 404);

        return redirect('/library#lists');
    }

    public function moderate(Request $request, int $user, int $film): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['moderator', 'admin'], true), 403);
        DB::table('entries')->where(['user_id' => $user, 'film' => $film])->update(['review' => null, 'published' => null]);

        return back();
    }

    public function role(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin' && ! $user->is($request->user()), 403);
        $user->role = $request->validate(['role' => 'required|in:admin,moderator,member'])['role'];
        $user->save();

        return back();
    }
}
