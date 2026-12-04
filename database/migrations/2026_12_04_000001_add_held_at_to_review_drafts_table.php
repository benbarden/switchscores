<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddHeldAtToReviewDraftsTable extends Migration
{
    public function up()
    {
        Schema::table('review_drafts', function (Blueprint $table) {
            // When staff checked a pending draft and put it aside, usually because its game isn't
            // in the database yet. Deliberately not a process status: a held draft still has none,
            // so the nightly parse keeps matching it and it converts once the game is added.
            $table->timestamp('held_at')->nullable()->after('process_status');
        });
    }

    public function down()
    {
        Schema::table('review_drafts', function (Blueprint $table) {
            $table->dropColumn('held_at');
        });
    }
}
