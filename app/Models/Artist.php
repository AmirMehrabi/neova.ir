<?php

namespace App\Models;

use App\Support\Persian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Artist extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saving(function (self $artist) {
            $artist->search_key = Persian::key($artist->name.' '.$artist->english.' '.$artist->slug);
        });
    }

    public function owners(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'artist_followers')->active()->withTimestamps();
    }

    public function claims(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'artist_claims')->withTimestamps();
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(Track::class);
    }

    public function scopeListed(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->doesntHave('owners')->orWhereHas('owners', fn ($u) => $u->active()));
    }

    public function manages(?User $user): bool
    {
        return $user && ($user->role === 'admin' || $this->owners()->whereKey($user->id)->exists());
    }

    public function url(): string
    {
        return '/artists/'.$this->slug;
    }

    public function avatar(): string
    {
        return $this->avatar_path ? '/media/'.$this->avatar_path : '/covers/6.webp';
    }

    public static function personal(User $user): self
    {
        $artist = self::firstOrCreate(['personal_id' => $user->id], ['name' => $user->name, 'slug' => self::whereSlug($user->username)->exists() ? 'member-'.$user->id.'-'.str()->random(6) : $user->username, 'avatar_path' => $user->avatar_path, 'banner_path' => $user->banner_path, 'is_verified_artist' => (bool) $user->is_verified_artist, 'bio' => $user->bio, 'location' => $user->location, 'website' => $user->website]);
        if ($artist->wasRecentlyCreated) {
            $artist->owners()->attach($user);
        }

        return $artist;
    }

    public static function resolveFor(User $user, ?int $id): self
    {
        $artist = $id ? self::findOrFail($id) : self::personal($user);
        abort_unless($artist->manages($user), 403);

        return $artist;
    }

    public static function choices(User $user): Builder
    {
        return self::when($user->role !== 'admin', fn ($q) => $q->whereHas('owners', fn ($q) => $q->whereKey($user->id)))->orderBy('name');
    }
}
