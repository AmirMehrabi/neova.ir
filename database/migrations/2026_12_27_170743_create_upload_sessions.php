<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upload_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('state')->default('draft')->index();
            $t->boolean('contribution')->default(false);
            $t->json('payload')->nullable();
            $t->string('destination')->nullable();
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamps();
        });
        Schema::create('upload_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_id')->constrained('upload_sessions')->cascadeOnDelete();
            $t->string('path')->nullable()->index();
            $t->string('cover')->nullable()->index();
            $t->string('name');
            $t->unsignedBigInteger('size');
            $t->string('mime');
            $t->string('checksum', 64)->nullable()->index();
            $t->json('metadata')->nullable();
            $t->string('stream_audio_path')->nullable()->index();
            $t->string('waveform_path')->nullable()->index();
            $t->unsignedInteger('duration_ms')->nullable();
            $t->boolean('failed')->default(false);
        });
        Schema::create('submission_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_id')->constrained('upload_sessions')->cascadeOnDelete();
            $t->foreignId('reviewer_id')->constrained('users');
            $t->string('decision');
            $t->text('reason')->nullable();
            $t->timestamp('created_at');
        });
        Schema::table('tracks', function (Blueprint $t) {
            $t->json('metadata')->nullable();
            $t->string('checksum', 64)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('tracks', fn (Blueprint $t) => $t->dropColumn(['metadata', 'checksum']));
        Schema::dropIfExists('submission_reviews');
        Schema::dropIfExists('upload_files');
        Schema::dropIfExists('upload_sessions');
    }
};
