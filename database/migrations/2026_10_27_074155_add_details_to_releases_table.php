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
        Schema::table('releases', function (Blueprint $table) {
            $table->string('title')->after('version');
            $table->string('github_url')->after('title');
            $table->string('type')->after('github_url');
            $table->text('notes')->after('type');
            $table->text('changelog')->after('notes');
            $table->boolean('notify_delegates')->default(true)->after('changelog');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('releases', function (Blueprint $table) {
            $table->dropColumn(['title', 'github_url', 'type', 'notes', 'changelog', 'notify_delegates']);
        });
    }
};
