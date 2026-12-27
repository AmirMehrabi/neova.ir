<?php

use App\Models\Playlist;
use App\Models\Track;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('neova:admin {email}', function () {
    $user = User::active()->whereNotNull('email_verified_at')->where('email', $this->argument('email'))->firstOrFail();
    $user->role = 'admin';
    $user->save();
    $this->info('Administrator assigned');
});
Artisan::command('neova:clean', function () {
    DB::table('upload_sessions')->where('state', 'draft')->where('expires_at', '<', now())->delete();
    DB::table('upload_files')->whereIn('session_id', DB::table('upload_sessions')->select('id')->whereIn('state', ['rejected', 'published'])->where('updated_at', '<', now()->subDays(30)))->delete();
    $disk = Storage::disk('local');
    foreach (['originals', 'streams', 'images'] as $dir) {
        foreach ($disk->files($dir) as $file) {
            if ($disk->lastModified($file) > now()->subDay()->timestamp) {
                continue;
            }
            $name = preg_replace('/^thumb-/', '', basename($file));
            $needed = $dir === 'images' ? User::where('avatar_path', $name)->orWhere('banner_path', $name)->exists() || Track::where('artwork_path', $name)->exists() || Playlist::where('artwork_path', $name)->exists() : Track::where('original_audio_path', $file)->orWhere('stream_audio_path', $file)->orWhere('waveform_path', $file)->exists();
            if (! $needed && ! DB::table('upload_files')->where('cover', $name)->orWhere('path', $file)->orWhere('stream_audio_path', $file)->orWhere('waveform_path', $file)->exists()) {
                $disk->delete($file);
            }
        }
    }
});
Schedule::command('neova:clean')->daily()->withoutOverlapping();
