<?php

namespace Database\Seeders;

use App\Models\Artist;
use App\Models\Track;
use Illuminate\Database\Seeder;

class ArtistSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);
        foreach (Track::whereNull('artist_id')->where('slug', 'like', 'demo-%')->with('user')->get() as $track) {
            $track->update(['uploaded_by' => $track->user_id, 'artist_id' => Artist::personal($track->user)->id]);
        }
    }
}
