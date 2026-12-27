<?php

namespace App\Jobs;

use App\Models\Track;
use App\Models\User;
use App\Notifications\Activity;
use App\Support\Media;
use App\Support\ReleasePublisher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class PrepareReleaseTrack implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 360;

    public int $backoff = 5;

    public function __construct(public int $release) {}

    private function next(object $session): ?object
    {
        $ids = array_column(json_decode($session->payload, true)['rows'], 'id');

        return DB::table('upload_files')->where('session_id', $this->release)->whereIn('id', $ids)->whereNull('duration_ms')->orderBy('id')->first();
    }

    public function handle(ReleasePublisher $publisher): void
    {
        $session = DB::table('upload_sessions')->find($this->release);
        if ($session?->state !== 'processing') {
            return;
        }
        $file = $this->next($session);
        $output = $file ? Media::convert(new Track(['original_audio_path' => $file->path])) : null;
        DB::transaction(function () use ($file, $output, $publisher) {
            $session = DB::table('upload_sessions')->lockForUpdate()->find($this->release);
            if ($session?->state !== 'processing') {
                return;
            }
            if ($file && ! DB::table('upload_files')->where('id', $file->id)->whereNull('duration_ms')->update($output)) {
                return;
            }
            if ($this->next($session)) {
                self::dispatch($this->release)->afterCommit();

                return;
            }
            $publisher->publish($session);
        });
    }

    public function failed(?Throwable $exception): void
    {
        DB::transaction(function () {
            $session = DB::table('upload_sessions')->lockForUpdate()->find($this->release);
            if ($session?->state !== 'processing') {
                return;
            }
            DB::table('upload_sessions')->where('id', $this->release)->update(['state' => 'failed', 'updated_at' => now()]);
            if ($file = $this->next($session)) {
                DB::table('upload_files')->where('id', $file->id)->update(['failed' => true]);
            }
            User::find($session->user_id)?->notify(new Activity('انتشار ناموفق بود. فایل‌ها را بررسی کنید.', '/studio/releases/'.$this->release));
        });
    }
}
