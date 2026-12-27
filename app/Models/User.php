<?php

namespace App\Models;

use App\Support\Persian;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'username', 'bio', 'website', 'location', 'avatar_path', 'banner_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory,Notifiable,SoftDeletes;

    protected $attributes = ['status' => 'active', 'role' => 'member'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'last_seen_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $u) {
            $u->username ??= 'user-'.strtolower(str()->random(10));
            $u->search_key = Persian::key($u->name);
        });
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('users.status', 'active');
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(Track::class);
    }

    public function playlists(): HasMany
    {
        return $this->hasMany(Playlist::class);
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'follows', 'user_id', 'artist_id')->active()->withTimestamps();
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'follows', 'artist_id', 'user_id')->active()->withTimestamps();
    }

    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(Track::class, 'likes')->withTimestamps();
    }

    public function reposts(): BelongsToMany
    {
        return $this->belongsToMany(Track::class, 'reposts')->withTimestamps();
    }

    public function history(): BelongsToMany
    {
        return $this->belongsToMany(Track::class, 'listening_histories')->withPivot('position')->withTimestamps();
    }

    public function savedLists(): BelongsToMany
    {
        return $this->belongsToMany(Playlist::class, 'playlist_saves')->withTimestamps();
    }

    public function avatar(): string
    {
        return $this->avatar_path ? '/media/'.$this->avatar_path : '/covers/6.webp';
    }

    public function url(): string
    {
        return '/@'.$this->username;
    }
}
