<?php

namespace App\Models;

use App\Support\Persian;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Guarded(['id'])]
class Track extends Model
{
    use SoftDeletes;

    public const FILE_FIELDS = [
        'filename' => 'نام فایل', 'artist' => 'هنرمند آهنگ', 'album' => 'نام آلبوم', 'albumArtist' => 'هنرمند آلبوم',
        'genre' => 'سبک فایل', 'date' => 'سال یا تاریخ', 'composer' => 'آهنگساز', 'copyright' => 'حق نشر',
    ];

    protected $with = ['artist'];

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function credits(): BelongsToMany
    {
        return $this->belongsToMany(Artist::class)->withPivot('credit', 'approved');
    }

    public function releases(): BelongsToMany
    {
        return $this->belongsToMany(Playlist::class)->where('type', 'album');
    }

    public function performer(): Artist|User
    {
        return $this->artist ?? $this->user;
    }

    protected $hidden = ['checksum', 'metadata', 'original_audio_path', 'stream_audio_path', 'waveform_path'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $t) {
            $t->slug ??= (string) str()->ulid();
            $t->search_key = Persian::key($t->title);
        });
        static::saved(fn () => self::invalidate());
        static::deleted(fn () => self::invalidate());
    }

    public static function invalidate(): void
    {
        cache()->forget('featured-v2');
        cache()->forget('trending-v2');
    }

    public function scopeVisible(Builder $q, ?User $viewer = null): Builder
    {
        return $q->where('processing_status', 'ready')->where('hidden', false)->whereHas('user', fn ($u) => $u->active())->where(function ($b) use ($viewer) {
            $b->where('visibility', 'public');
            if ($viewer) {
                $b->orWhere('tracks.user_id', $viewer->id);
            }
        });
    }

    public function scopeCards(Builder $q): Builder
    {
        return $q->with('user', 'genre')->withCount('likes', 'comments', 'reposts', 'plays');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'likes')->active();
    }

    public function reposts(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'reposts')->active();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->whereHas('user', fn ($q) => $q->active());
    }

    public function plays(): HasMany
    {
        return $this->hasMany(Play::class);
    }

    public function url(): string
    {
        return '/tracks/'.$this->slug;
    }

    public function cover(bool $small = false): string
    {
        return $this->artwork_path ? '/media/'.($small ? 'thumb-' : '').$this->artwork_path : '/covers/6.webp';
    }

    public function card(): array
    {
        return ['id' => $this->id, 'title' => $this->title, 'url' => $this->url(), 'cover' => $this->cover(true), 'artist' => $this->performer()->name, 'profile' => $this->performer()->url(), 'private' => $this->visibility === 'private', 'duration' => $this->duration_ms / 1000];
    }
}
