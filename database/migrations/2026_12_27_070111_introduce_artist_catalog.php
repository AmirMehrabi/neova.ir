<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artists', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('search_key', 500);
            $t->foreignId('personal_id')->nullable()->unique()->constrained('users');
            foreach (['english', 'avatar_path', 'banner_path', 'location', 'style', 'website'] as $field) {
                $t->string($field)->nullable();
            }
            $t->text('bio')->nullable();
            $t->boolean('is_verified_artist')->default(false);
            $t->timestamps();
        });
        foreach (['artist_user', 'artist_followers', 'artist_claims'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->foreignId('artist_id')->constrained()->cascadeOnDelete();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->unique(['artist_id', 'user_id']);
                $t->timestamps();
            });
        }
        Schema::table('tracks', function (Blueprint $t) {
            $t->foreignId('artist_id')->nullable()->constrained();
            $t->foreignId('uploaded_by')->nullable()->constrained('users');
        });
        Schema::create('artist_track', function (Blueprint $t) {
            $t->foreignId('artist_id')->constrained();
            $t->foreignId('track_id')->constrained()->cascadeOnDelete();
            $t->string('credit', 32);
            $t->boolean('approved')->default(false);
            $t->unique(['artist_id', 'track_id', 'credit']);
        });
        Schema::create('albums', function (Blueprint $t) {
            $t->id();
            $t->foreignId('playlist_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('artist_id')->constrained();
            $t->string('format')->default('album');
            $t->string('label')->nullable();
            $t->timestamps();
        });
        Schema::table('playlist_track', function (Blueprint $t) {
            $t->unsignedSmallInteger('disc')->default(1);
        });
        DB::transaction(function () {
            foreach (DB::table('users')->where(fn ($q) => $q->whereIn('id', DB::table('tracks')->select('user_id'))->orWhereIn('id', DB::table('playlists')->where('type', 'album')->select('user_id')))->get() as $user) {
                $id = DB::table('artists')->insertGetId(['personal_id' => $user->id, 'slug' => $user->username, 'name' => $user->name, 'search_key' => $user->search_key ?? $user->name, 'avatar_path' => $user->avatar_path, 'banner_path' => $user->banner_path, 'bio' => $user->bio, 'location' => $user->location, 'website' => $user->website, 'is_verified_artist' => $user->is_verified_artist, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('artist_user')->insert(['artist_id' => $id, 'user_id' => $user->id]);
                DB::table('tracks')->where('user_id', $user->id)->update(['artist_id' => $id, 'uploaded_by' => $user->id]);
                foreach (DB::table('playlists')->where('type', 'album')->where('user_id', $user->id)->pluck('id') as $list) {
                    DB::table('albums')->insert(['artist_id' => $id, 'playlist_id' => $list]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('playlist_track', fn (Blueprint $t) => $t->dropColumn('disc'));
        foreach (['albums', 'artist_track', 'artist_user', 'artist_followers', 'artist_claims'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('tracks', function (Blueprint $t) {
            $t->dropConstrainedForeignId('artist_id');
            $t->dropConstrainedForeignId('uploaded_by');
        });
        Schema::dropIfExists('artists');
    }
};
