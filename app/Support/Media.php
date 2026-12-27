<?php

namespace App\Support;

use App\Models\Track;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class Media
{
    public static function imageRules(): array
    {
        return ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.config('neova.image_mb') * 1024, 'dimensions:max_width=5000,max_height=5000'];
    }

    public static function image(UploadedFile|string $file): string
    {
        $image = @imagecreatefromstring(file_get_contents($file instanceof UploadedFile ? $file->path() : $file));
        if (! $image) {
            throw ValidationException::withMessages(['image' => 'تصویر قابل خواندن نیست.']);
        }
        $name = str()->uuid().'.webp';
        $disk = Storage::disk('local');
        $disk->makeDirectory('images');
        foreach (['' => 1280, 'thumb-' => 350] as $prefix => $max) {
            $scaled = imagescale($image, min(imagesx($image), $max));
            if (! $scaled || ! imagewebp($scaled, $disk->path('images/'.$prefix.$name), 87)) {
                throw new \RuntimeException('Image conversion failed');
            }
        }

        return $name;
    }

    private static function run(array $cmd): string
    {
        $proc = new Process($cmd);
        $proc->setTimeout(130);
        $proc->mustRun();

        return $proc->getOutput();
    }

    public static function convert(Track $track): array
    {
        $disk = Storage::disk('local');
        $source = $disk->path($track->original_audio_path);
        $input = ['-protocol_whitelist', 'file', '-format_whitelist', 'mp3,wav,flac,ogg,mov,mp4,m4a,3gp,3g2,mj2', '-i', $source];
        $probe = json_decode(self::run([config('neova.ffprobe'), '-v', 'error', '-select_streams', 'a:0', '-show_entries', 'stream=codec_name:format=duration', '-of', 'json', ...$input]), true);
        $duration = (float) ($probe['format']['duration'] ?? 0);
        $limit = config('neova.seconds');
        if (empty($probe['streams'][0]) || $duration <= 0 || $duration > $limit) {
            throw new \RuntimeException('Unsupported audio or duration');
        }
        $disk->makeDirectory('streams');
        $base = 'streams/'.str()->uuid();
        $mp3 = $base.'.mp3';
        $wave = $base.'.json';
        try {
            $ff = [config('neova.ffmpeg'), '-nostdin', '-v', 'error', '-threads', '2'];
            self::run([...$ff, '-xerror', ...$input, '-map', '0:a:0', '-map_metadata', '-1', '-t', (string) ($limit + 1), '-c:a', 'libmp3lame', '-b:a', '192k', $disk->path($mp3)]);
            $actual = (float) self::run([config('neova.ffprobe'), '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', $disk->path($mp3)]);
            if ($actual <= 0 || $actual > $limit + 0.2) {
                throw new \RuntimeException('Invalid stream duration');
            }
            $raw = self::run([...$ff, '-i', $disk->path($mp3), '-ac', '1', '-ar', '2000', '-f', 's16le', 'pipe:1']);
            $size = max(2, (int) ceil(strlen($raw) / 2000) * 2);
            $peaks = [];
            foreach (str_split($raw, $size) as $chunk) {
                $samples = unpack('s*', $chunk);
                $peaks[] = max(max($samples), -min($samples));
            }
            $max = max(1, max($peaks));
            if (! $disk->put($wave, json_encode(array_map(fn ($p) => round($p / $max, 3), $peaks)))) {
                throw new \RuntimeException('Waveform unavailable');
            }

            return ['duration_ms' => (int) round($actual * 1000), 'stream_audio_path' => $mp3, 'waveform_path' => $wave];
        } catch (\Throwable $e) {
            $disk->delete([$mp3, $wave]);
            throw $e;
        }
    }

    public static function inspect(UploadedFile $file, User $viewer): array
    {
        $input = ['-protocol_whitelist', 'file', '-format_whitelist', 'mp3,wav,flac,ogg,mov,mp4,m4a,3gp,3g2,mj2', '-i', $file->path()];
        $probe = new Process([config('neova.ffprobe'), '-v', 'error', ...$input, '-show_entries', 'format=duration:format_tags=title,artist,album,track,disc,genre,comment,description,date,album_artist,composer,copyright,keywords:stream=codec_type:stream_tags=title,artist,album,track,disc,genre,comment,description,date,album_artist,composer,copyright,keywords:stream_disposition=attached_pic', '-of', 'json']);
        $probe->setTimeout(20)->run();
        $data = json_decode($probe->getOutput(), true);
        abort_unless($probe->isSuccessful() && in_array('audio', array_column($data['streams'] ?? [], 'codec_type')), 422);
        $audio = collect($data['streams'])->firstWhere('codec_type', 'audio');
        $tags = array_change_key_case($data['format']['tags'] ?? []) + array_change_key_case($audio['tags'] ?? []);
        $title = $tags['title'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $cover = null;
        if (collect($data['streams'])->contains(fn ($s) => $s['disposition']['attached_pic'] ?? false)) {
            $image = new Process([config('neova.ffmpeg'), '-v', 'error', ...$input, '-map', '0:v:0', '-frames:v', '1', '-vf', 'scale=800:800:force_original_aspect_ratio=decrease', '-f', 'image2pipe', '-c:v', 'mjpeg', 'pipe:1']);
            if ($image->setTimeout(20)->run() === 0) {
                $cover = 'data:image/jpeg;base64,'.base64_encode($image->getOutput());
            }
        }

        return [
            'date' => $tags['date'] ?? '',
            'albumArtist' => $tags['album_artist'] ?? '',
            'composer' => $tags['composer'] ?? '',
            'copyright' => $tags['copyright'] ?? '',
            'tags' => $tags['keywords'] ?? '',
            'title' => $title,
            'cover' => $cover,
            'genre' => $tags['genre'] ?? '',
            'description' => $tags['description'] ?? $tags['comment'] ?? '',
            'artist' => $tags['artist'] ?? '',
            'album' => $tags['album'] ?? '',
            'number' => (int) ($tags['track'] ?? 0),
            'disc' => max(1, (int) ($tags['disc'] ?? 1)),
            'seconds' => round((float) ($data['format']['duration'] ?? 0)),
            'duplicate' => Track::visible($viewer)->where('search_key', Persian::key($title))->exists(),
        ];
    }
}
