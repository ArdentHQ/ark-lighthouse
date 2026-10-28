<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_milestone_reminders')->default(true);
            $table->boolean('notify_releases')->default(true);
            $table->boolean('notify_outdated_node')->default(false);
            $table->boolean('notify_missed_blocks')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['notify_milestone_reminders', 'notify_releases', 'notify_outdated_node', 'notify_missed_blocks']);
        });
    }
};
