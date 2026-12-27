<?php

namespace App\Http\Requests;

use App\Models\Track;
use App\Support\Media;
use Illuminate\Foundation\Http\FormRequest;

class TrackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('track') || $this->user()->can('update', $this->route('track'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->tags)) {
            $this->merge(['tags' => array_values(array_unique(array_filter(array_map('trim', preg_split('/[,،#]/u', $this->tags)))))]);
        }
    }

    public function rules(): array
    {
        return [
            'metadata' => ['sometimes', 'array:'.implode(',', array_keys(Track::FILE_FIELDS)).',number,disc'],
            'metadata.number' => 'nullable|integer|between:1,999',
            'metadata.disc' => 'nullable|integer|between:1,999',
            ...collect(Track::FILE_FIELDS)->mapWithKeys(fn (string $label, string $key) => ['metadata.'.$key => 'nullable|string|max:255'])->all(),
            'title' => 'required|string|max:150', 'genre_id' => 'required|integer|exists:genres,id', 'description' => 'nullable|string|max:5000', 'visibility' => 'required|in:private,public', 'artwork' => Media::imageRules(), 'tags' => 'nullable|array|max:'.config('neova.tags'), 'tags.*' => 'string|max:40', 'rights' => $this->isMethod('post') ? 'accepted' : 'nullable', 'audio' => $this->isMethod('post') ? ['required', 'file', 'extensions:mp3,wav,ogg,m4a,flac', 'mimetypes:audio/mpeg,audio/x-wav,audio/wav,audio/flac,audio/x-flac,audio/ogg,application/ogg,audio/mp4,video/mp4,audio/x-m4a', 'max:'.config('neova.audio_mb') * 1024] : ['prohibited']];
    }
}
