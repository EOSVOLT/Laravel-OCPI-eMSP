<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * A party code identifies a peer only within the party it is connected to: the same peer
     * (e.g. DE*ENA) can be connected to several of our parties, one child party each.
     */
    public function up(): void
    {
        Schema::table(config('ocpi.database.table.prefix') . 'parties', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->unique(['parent_id', 'code']);
            // Lookups by code alone no longer have the unique index to use.
            $table->index('code');
        });
    }

    /**
     * Fails while two parties share a code; those have to be removed first.
     */
    public function down(): void
    {
        Schema::table(config('ocpi.database.table.prefix') . 'parties', function (Blueprint $table) {
            $table->dropIndex(['code']);
            $table->dropUnique(['parent_id', 'code']);
            $table->unique('code');
        });
    }
};
