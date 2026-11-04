<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Drop the posts this application no longer shows or reads.
     */
    public function up(): void
    {
        DB::table('news_posts')->where('source', 'x')->delete();
    }

    /**
     * The deleted posts came from an account no longer synced, so there is
     * nothing to put back.
     */
    public function down(): void
    {
        //
    }
};
