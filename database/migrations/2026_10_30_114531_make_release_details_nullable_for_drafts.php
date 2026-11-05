<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('releases', function (Blueprint $table) {
            $table->string('title')->nullable()->change();
            $table->string('github_url')->nullable()->change();
            $table->text('notes')->nullable()->change();
            $table->text('changelog')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('releases', function (Blueprint $table) {
            $table->string('title')->nullable(false)->change();
            $table->string('github_url')->nullable(false)->change();
            $table->text('notes')->nullable(false)->change();
            $table->text('changelog')->nullable(false)->change();
        });
    }
};
