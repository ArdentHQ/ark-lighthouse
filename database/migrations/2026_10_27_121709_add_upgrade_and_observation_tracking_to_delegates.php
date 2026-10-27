<?php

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
        Schema::create('delegate_upgrades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delegate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('release_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['delegate_id', 'release_id']);
        });

        Schema::table('delegates', function (Blueprint $table) {
            $table->string('observed_version')->nullable()->after('notified_at');
            $table->timestamp('observed_at')->nullable()->after('observed_version');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('delegates', function (Blueprint $table) {
            $table->dropColumn(['observed_version', 'observed_at']);
        });

        Schema::dropIfExists('delegate_upgrades');
    }
};
