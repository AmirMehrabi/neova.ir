<?php

namespace App\Models;

use App\Support\Persian;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded(['id'])]
class Genre extends Model
{
    protected static function booted(): void
    {
        static::saving(function (self $item) {
            $item->search_key = Persian::key($item->name);
            $item->slug ??= (string) str()->ulid();
        });
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(Track::class);
    }
}
