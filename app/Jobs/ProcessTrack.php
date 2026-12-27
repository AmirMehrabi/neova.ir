<?php

namespace App\Jobs;

use App\Models\Track;
use App\Notifications\Activity;
use App\Support\Media;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ProcessTrack implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 360;

    public int $backoff = 5;

    public function __construct(public int $trackId) {}

    public function handle(): void
    {
        $t = Track::find($this->trackId);
        if (! $t || $t->processing_status === 'ready') {
            return;
        }
        $t->update(['processing_status' => 'processing', 'processing_error' => null]);
        $files = Media::convert($t);
        if (! $t->fresh() || ! Track::whereKey($t->id)->where('processing_status', 'processing')->update($files + ['published_at' => now(), 'processing_status' => 'ready'])) {
            Storage::disk('local')->delete([$files['stream_audio_path'], $files['waveform_path']]);

            return;
        }
        Track::invalidate();
        $t->user?->notify(new Activity('آهنگ «'.$t->title.'» آمادهٔ پخش است.', $t->url()));
    }

    public function failed(?\Throwable $e): void
    {
        $t = Track::find($this->trackId);
        if ($t && $t->processing_status !== 'ready') {
            $t->update(['processing_status' => 'failed', 'processing_error' => 'فایل صوتی قابل پردازش نیست. مدت و قالب فایل را بررسی کنید.']);
            $t->user?->notify(new Activity('پردازش «'.$t->title.'» ناموفق بود.', '/studio/tracks'));
        }
    }
}
