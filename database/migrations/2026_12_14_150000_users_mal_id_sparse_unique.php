<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A user that comes from a MyAnimeList list (the search of users) is stored by its username before anyone crawls its
 * profile, so it has no `mal_id` yet: the unique index has to skip the documents without one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('mal_id');
            $table->sparse_and_unique('mal_id', ['name' => 'mal_id']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('mal_id');
            $table->unique(['mal_id' => 1], 'mal_id');
        });
    }
};
