<?php

use App\Support\Persian;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('username', 30)->nullable()->unique();
            $t->string('search_key')->nullable()->index();
            foreach (['avatar_path', 'banner_path', 'location', 'website'] as $field) {
                $t->string($field)->nullable();
            }
            $t->text('bio')->nullable();
            $t->string('role')->default('member');
            $t->string('status')->default('active');
            $t->boolean('is_verified_artist')->default(false);
            $t->timestamp('last_seen_at')->nullable();
            $t->softDeletes();
        });
        DB::table('users')->orderBy('id')->eachById(function ($u) {
            DB::table('users')->where('id', $u->id)->update(['username' => 'user-'.$u->id, 'search_key' => Persian::key($u->name)]);
        });
        foreach (['genres', 'tags'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->string('name')->unique();
                $t->string('slug')->unique();
                $t->string('search_key')->index();
                $t->timestamps();
            });
        }
        foreach (['tracks', 'playlists'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->string('title');
                $t->string('slug')->unique();
                $t->string('search_key')->index();
                $t->text('description')->nullable();
                $t->string('artwork_path')->nullable();
                $t->string('visibility')->default('private');
                $t->timestamps();
                $t->softDeletes();
                if ($table === 'tracks') {
                    $t->foreignId('genre_id')->constrained();
                    foreach (['original_audio_path', 'stream_audio_path', 'waveform_path', 'mime_type', 'processing_error'] as $field) {
                        $t->string($field)->nullable();
                    }
                    $t->unsignedInteger('duration_ms')->default(0);
                    $t->unsignedBigInteger('file_size')->default(0);
                    $t->string('processing_status')->default('pending');
                    $t->timestamp('published_at')->nullable();
                    $t->boolean('hidden')->default(false);
                    $t->index(['visibility', 'processing_status', 'hidden', 'published_at']);
                } else {
                    $t->string('type')->default('playlist');
                    $t->date('released_at')->nullable();
                }
            });
        }
        foreach (['likes', 'reposts', 'follows', 'playlist_saves', 'tag_track', 'playlist_track', 'listening_histories', 'featured_tracks'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $a = match ($table) {
                    'tag_track' => 'tag','playlist_track' => 'playlist',default => 'user'
                };
                $b = match ($table) {
                    'follows' => 'artist','playlist_saves' => 'playlist',default => 'track'
                };
                $t->foreignId($a.'_id')->constrained()->cascadeOnDelete();
                $t->foreignId($b.'_id')->constrained($b === 'artist' ? 'users' : $b.'s')->cascadeOnDelete();
                $t->unique([$a.'_id', $b.'_id']);
                if ($table === 'featured_tracks') {
                    $t->unique('track_id');
                }
                if (in_array($table, ['playlist_track', 'listening_histories'])) {
                    $t->unsignedInteger('position')->default(0);
                }
                $t->timestamps();
            });
        }
        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('track_id')->constrained()->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $t->text('body');
            $t->unsignedInteger('at_ms')->nullable();
            $t->timestamps();
        });
        Schema::create('plays', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('track_id')->constrained()->cascadeOnDelete();
            $t->string('listener', 80);
            $t->uuid('session_key')->unique();
            $t->timestamps();
            $t->index(['track_id', 'listener', 'created_at']);
            $t->index('created_at');
        });
        foreach (['reports', 'moderation_actions'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained();
                $t->string('target_type');
                $t->unsignedBigInteger('target_id');
                $t->string('action')->default('pending');
                $t->text('reason');
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (explode(' ', 'moderation_actions reports plays comments featured_tracks listening_histories playlist_track tag_track playlist_saves follows reposts likes playlists tracks tags genres') as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['username']);
            $t->dropIndex(['search_key']);
            $t->dropColumn(explode(' ', 'username search_key avatar_path banner_path location website bio role status is_verified_artist last_seen_at deleted_at'));
        });
    }
};
