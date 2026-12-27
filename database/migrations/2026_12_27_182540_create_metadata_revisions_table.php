<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metadata_revisions', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 12);
            $t->unsignedBigInteger('item_id');
            $t->index(['kind', 'item_id']);
            $t->string('title');
            $t->foreignId('author_id')->constrained('users');
            $t->string('state', 16)->index();
            $t->json('original');
            $t->json('changes');
            $t->text('summary');
            $t->foreignId('reviewer_id')->nullable()->constrained('users');
            $t->text('feedback')->nullable();
            $t->timestamp('created_at');
            $t->timestamp('reviewed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metadata_revisions');
    }
};
