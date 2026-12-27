<?php

namespace Database\Seeders;

use App\Jobs\ProcessTrack;
use App\Models\Comment;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Track;
use App\Models\User;
use App\Support\Media;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Local only');
        }
        $disk = Storage::disk('local');
        $disk->makeDirectory('originals');
        $accounts = 'demo-access.json';
        $credentials = $disk->exists($accounts) ? $disk->json($accounts) : [];
        $names = explode('|', 'آرمان راد|رها و نیما|کاوه|گروه ساحل|کیان مهر|سارا راد|Nova Band|ماهان|آرین|پرهام|سهراب|دی‌جی راد|آوا|باران|نگین|آرش|سینا|تابان|نیما|زیبا|مدیر نوا');
        foreach ($names as $i => $name) {
            $handle = $i === 20 ? 'demo-admin' : ($i < 12 ? 'artist-' : 'listener-').($i + 1);
            $email = $handle.'@neova.test';
            if (! isset($credentials[$handle]) || ! User::withTrashed()->whereKey($credentials[$handle]['id'])->where('email', $email)->exists()) {
                if (User::withTrashed()->where('username', $handle)->orWhere('email', $email)->exists()) {
                    throw new \RuntimeException('Demo identity already taken');
                }
                $pass = str()->random(22);
                $u = User::forceCreate(['username' => $handle, 'email' => $email, 'name' => $name, 'password' => $pass, 'email_verified_at' => now(), 'role' => $i === 20 ? 'admin' : 'member', 'is_verified_artist' => $i < 5, 'avatar_path' => Media::image(public_path('covers/'.($i % 16).'.webp')), 'bio' => 'صفحهٔ آزمایشی نوا', 'location' => 'تهران']);
                $credentials[$handle] = ['id' => $u->id, 'password' => $pass];
                $disk->put($accounts, json_encode($credentials, JSON_PRETTY_PRINT));
                chmod($disk->path($accounts), 0600);
            }
            $users[$i] = User::whereKey($credentials[$handle]['id'])->where('email', $email)->firstOrFail();
        }
        $titles = explode('|', 'غروب تهران|آن سوی ماه|دیروز|موج آخر|جاده چالوس|صورتی|مدار صفر|تهران بدون تو|دشت شقایق|بازتاب|سایه‌روشن|نیمه‌شب');
        foreach (explode('|', 'پاپ|رپ فارسی|هیپ‌هاپ|الکترونیک|راک|سنتی|تلفیقی|بی‌کلام|کلاسیک|جاز|آر اند بی|امبینت') as $i => $name) {
            $genre = Genre::firstOrCreate(['name' => $name]);
            $t = Track::firstOrNew(['slug' => 'demo-'.($i + 1), 'user_id' => $users[$i]->id]);
            if (! $t->exists) {
                $path = 'originals/'.str()->uuid().'.wav';
                $filter = 'anoisesrc=color=pink:amplitude=0.07:duration=14:seed='.($i + 10).',tremolo=f='.(.4 + .12 * $i).':d=0.95,afade=in:d=1,afade=out:st=13:d=1';
                (new Process([config('neova.ffmpeg'), '-v', 'error', '-f', 'lavfi', '-i', $filter, $disk->path($path)]))->mustRun();
                $t->fill(['title' => $titles[$i], 'description' => 'نمونهٔ تست صدا برای بررسی پخش و شکل موج، بدون موسیقی', 'genre_id' => $genre->id, 'visibility' => 'public', 'original_audio_path' => $path, 'mime_type' => 'audio/wav', 'file_size' => $disk->size($path), 'artwork_path' => Media::image(public_path('covers/'.$i.'.webp'))])->save();
            }
            if ($t->processing_status !== 'ready') {
                (new ProcessTrack($t->id))->handle();
            }
            $tracks[] = $t;
            if ($i < 6) {
                DB::table('featured_tracks')->insertOrIgnore(['track_id' => $t->id, 'user_id' => $users[20]->id, 'created_at' => now(), 'updated_at' => now()]);
            }
            if (! $t->plays()->exists()) {
                $plays = [];
                for ($j = 0; $j < 42 + $i; $j++) {
                    $plays[] = ['listener' => "demo-$j", 'track_id' => $t->id, 'session_key' => (string) str()->uuid(), 'created_at' => now()->subHours(($j * 13 + $i * 7) % 400)];
                }
                DB::table('plays')->insert($plays);
            }
            foreach (['چه فضای خوبی!', 'کاور خیلی جذابه', 'منتظر کار بعدی هستم', 'ممنون بابت اشتراک‌گذاری', 'چه حس خوبی'] as $j => $body) {
                Comment::firstOrCreate(['user_id' => $users[12 + (($i + $j) % 8)]->id, 'track_id' => $t->id, 'body' => $body, 'at_ms' => 1000 + 2300 * $j]);
            }
        }
        foreach (array_slice($users, 0, 20) as $i => $u) {
            for ($j = 1; $j <= 6; $j++) {
                $k = ($i + $j) % 12;
                $u->likes()->syncWithoutDetaching([$tracks[$k]->id]);
                if ($j <= 3) {
                    $u->following()->syncWithoutDetaching([$users[$k]->id]);
                }
                if ($j <= 2) {
                    $u->reposts()->syncWithoutDetaching([$tracks[$k]->id]);
                }
            }
        }
        foreach (explode('|', 'شهر در غروب|مسیر ماه|روزهای دور|آرامش شب|در مسیر خانه|صبح جمعه|منتخب هفته|جاده‌های شمال|بعد از باران') as $i => $title) {
            $p = Playlist::firstOrNew(['slug' => 'sample-'.$i, 'user_id' => $users[$i]->id]);
            if (! $p->exists) {
                $p->fill(['type' => $i < 3 ? 'album' : 'playlist', 'visibility' => 'public', 'title' => $title, 'artwork_path' => Media::image(public_path('covers/'.(($i + 12) % 16).'.webp'))])->save();
            }
            if (! $p->tracks()->exists()) {
                for ($j = 0; $j < ($i < 3 ? 1 : 6); $j++) {
                    $p->tracks()->attach($tracks[($i + $j) % 12]->id, ['position' => $j]);
                }
            }
        }
        $this->call([ArtistSeeder::class, AlbumSeeder::class]);
        Track::invalidate();
        $this->command->info('Local test credentials: '.$disk->path($accounts));
    }
}
