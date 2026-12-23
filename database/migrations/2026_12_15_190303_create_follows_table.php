<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follows', function (Blueprint $t): void {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $t->primary(['user_id', 'author_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follows');
    }
};
