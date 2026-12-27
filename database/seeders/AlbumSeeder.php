<?php

namespace Database\Seeders;

use App\Models\Artist;
use App\Models\Playlist;
use Illuminate\Database\Seeder;

class AlbumSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);
        foreach (Playlist::where('type', 'album')->where('slug', 'like', 'sample-%')->doesntHave('album')->with('user')->get() as $list) {
            $list->album()->create(['artist_id' => Artist::personal($list->user)->id]);
        }
    }
}
