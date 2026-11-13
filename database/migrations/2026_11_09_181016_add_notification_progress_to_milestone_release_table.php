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
        Schema::table('milestone_release', function (Blueprint $table) {
            $table->timestamp('announced_activates_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamp('activation_notified_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('milestone_release', function (Blueprint $table) {
            $table->dropColumn(['announced_activates_at', 'reminded_at', 'activation_notified_at']);
        });
    }
};
