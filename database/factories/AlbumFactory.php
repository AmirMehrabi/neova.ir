<?php

namespace Database\Factories;

use App\Models\Album;
use App\Models\Artist;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Album>
 */
class AlbumFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'artist_id' => Artist::factory(), 'playlist_id' => fn () => User::factory()->create()->playlists()->create(['title' => fake()->word(), 'type' => 'album', 'visibility' => 'private'])->id,
        ];
    }
}
