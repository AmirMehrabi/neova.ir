<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t): void {
            $t->string('role')->default('member');
        });
        Schema::create('entries', function (Blueprint $t): void {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('film');
            $t->primary(['user_id', 'film']);
            $t->boolean('saved')->default(false);
            $t->boolean('favorite')->default(false);
            $t->date('watched')->nullable();
            $t->decimal('rating', 2, 1)->nullable();
            $t->text('review')->nullable();
            $t->timestamp('published')->nullable()->index();
        });
        Schema::create('playlists', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->json('films');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('playlists');
        Schema::dropIfExists('entries');
        Schema::table('users', function (Blueprint $t): void {
            $t->dropColumn('role');
        });
    }
};
