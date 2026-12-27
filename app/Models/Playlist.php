<?php

namespace App\Models;

use App\Support\Persian;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Guarded(['id'])]
class Playlist extends Model
{
    use SoftDeletes;

    protected $with = ['album'];

    public function album(): HasOne
    {
        return $this->hasOne(Album::class);
    }

    public function performer(): Artist|User
    {
        return $this->album?->artist ?? $this->user;
    }

    protected static function booted(): void
    {
        static::saving(function (self $p) {
            $p->slug ??= (string) str()->ulid();
            $p->search_key = Persian::key($p->title);
        });
    }

    public function scopeVisible(Builder $q, ?User $viewer = null): Builder
    {
        return $q->whereHas('user', fn ($u) => $u->active())->where(fn ($b) => $b->where('visibility', 'public')->orWhere('playlists.user_id', $viewer?->id));
    }

    public function tracks(): BelongsToMany
    {
        return $this->belongsToMany(Track::class)->withPivot('position', 'disc')->withTimestamps()->orderByPivot('position');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function url(): string
    {
        return '/playlists/'.$this->slug;
    }

    public function cover(): string
    {
        return $this->artwork_path ? '/media/thumb-'.$this->artwork_path : ($this->tracks->first()?->cover(true) ?? '/covers/6.webp');
    }
}
