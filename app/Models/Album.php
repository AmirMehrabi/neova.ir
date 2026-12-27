<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Album extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $with = ['artist'];

    public const FORMATS = ['album' => 'آلبوم', 'single' => 'تک‌آهنگ', 'ep' => 'EP', 'live' => 'اجرای زنده', 'remix' => 'ریمیکس', 'compilation' => 'مجموعه'];

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }
}
