<?php

namespace App\Support;

use App\Models\Playlist;
use App\Models\Tag;
use App\Models\Track;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Metadata
{
    public const LABELS = [
        'title' => 'عنوان', 'description' => 'توضیحات', 'genre_id' => 'سبک در نوا', 'tags' => 'برچسب‌ها',
        'number' => 'شماره آهنگ در فایل', 'disc' => 'شماره دیسک در فایل', 'label' => 'ناشر', 'released_at' => 'تاریخ انتشار',
    ] + Track::FILE_FIELDS;

    public static function values(Track|Playlist $item): array
    {
        $values = $item->only('title', 'description');
        if ($item instanceof Playlist) {
            return $values + ['label' => $item->album->label, 'released_at' => $item->released_at];
        }
        $metadata = json_decode($item->metadata ?? '{}', true);
        $values += ['genre_id' => $item->genre_id, 'tags' => $item->tags()->orderBy('name')->pluck('name')->join('، ') ?: null];
        foreach ([...array_keys(Track::FILE_FIELDS), 'number', 'disc'] as $key) {
            $values[$key] = $metadata[$key] ?? null;
        }

        return $values;
    }

    public static function rules(Track|Playlist $item, bool $direct): array
    {
        $rules = ['title' => 'sometimes|required|string|max:150'];
        if ($item instanceof Playlist) {
            return $rules + ['description' => 'nullable|string|max:4000', 'label' => 'nullable|string|max:150', 'released_at' => 'nullable|date_format:Y-m-d'];
        }
        $rules += ['description' => 'nullable|string|max:5000', 'genre_id' => 'sometimes|required|integer|exists:genres,id', 'tags' => 'nullable|string|max:500', 'number' => 'nullable|integer|between:1,999', 'disc' => 'nullable|integer|between:1,999'];
        foreach (array_keys(Track::FILE_FIELDS) as $key) {
            if ($direct || $key !== 'filename') {
                $rules[$key] = 'nullable|string|max:255';
            }
        }

        return $rules;
    }

    public static function normalize(array $values): array
    {
        if (isset($values['tags'])) {
            $names = collect(preg_split('/[,،#]/u', $values['tags']))->map(fn (string $s) => trim($s))->filter()->unique()->sort();
            if ($names->count() > config('neova.tags') || $names->contains(fn (string $s) => mb_strlen($s) > 40)) {
                throw ValidationException::withMessages(['tags' => 'تعداد یا طول برچسب‌ها بیش از حد مجاز است.']);
            }
            $values['tags'] = $names->join('، ') ?: null;
        }
        foreach (['genre_id', 'number', 'disc'] as $key) {
            if (isset($values[$key])) {
                $values[$key] = (int) $values[$key];
            }
        }

        return $values;
    }

    public static function record(Track|Playlist $item, array $original, array $values, string $summary, string $state = 'direct'): ?int
    {
        $changes = array_filter($values, fn ($value, $key) => (string) $value !== (string) ($original[$key] ?? null), ARRAY_FILTER_USE_BOTH);
        if (! $changes) {
            return null;
        }

        return DB::table('metadata_revisions')->insertGetId([
            'kind' => $item instanceof Track ? 'track' : 'album', 'item_id' => $item->id, 'title' => $original['title'] ?? $item->title,
            'author_id' => auth()->id(), 'summary' => $summary, 'created_at' => now(), 'state' => $state,
            'original' => json_encode(Arr::only($original, array_keys($changes))), 'changes' => json_encode($changes),
        ]);
    }

    public static function apply(Track|Playlist $item, array $changes): void
    {
        $item->fill(Arr::only($changes, ['title', 'description', 'genre_id', 'released_at']));
        if ($item instanceof Playlist) {
            if (array_key_exists('label', $changes)) {
                $item->album->update(['label' => $changes['label']]);
            }
        } else {
            $fields = Arr::only($changes, [...array_keys(Track::FILE_FIELDS), 'number', 'disc']);
            if ($fields) {
                $item->metadata = json_encode($fields + json_decode($item->metadata ?? '{}', true));
            }
            if (array_key_exists('tags', $changes)) {
                $names = $changes['tags'] ? explode('، ', $changes['tags']) : [];
                $item->tags()->sync(array_map(fn (string $name) => Tag::firstOrCreate(['name' => $name])->id, $names));
            }
        }
        $item->save();
    }
}
