<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('delegate_user')->insertUsing(
            ['delegate_id', 'user_id', 'created_at', 'updated_at'],
            DB::table('delegates')
                ->whereNotNull('user_id')
                ->select(['id', 'user_id', 'updated_at', 'updated_at']),
        );

        Schema::table('delegates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('delegates', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('is_resigned')->constrained()->nullOnDelete();
        });
    }
};
