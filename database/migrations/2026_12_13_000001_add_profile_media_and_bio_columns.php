<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'avatar')) {
                $table->string('avatar')->nullable();
            }
            if (! Schema::hasColumn('users', 'banner')) {
                $table->string('banner')->nullable();
            }
            if (! Schema::hasColumn('users', 'bio')) {
                $table->string('bio', 300)->nullable();
            }
        });

        Schema::table('communities', function (Blueprint $table) {
            if (! Schema::hasColumn('communities', 'avatar')) {
                $table->string('avatar')->nullable();
            }
            if (! Schema::hasColumn('communities', 'banner')) {
                $table->string('banner')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $drop = array_values(array_filter(
                ['avatar', 'banner', 'bio'],
                fn (string $col) => Schema::hasColumn('users', $col)
            ));
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });

        Schema::table('communities', function (Blueprint $table) {
            $drop = array_values(array_filter(
                ['avatar', 'banner'],
                fn (string $col) => Schema::hasColumn('communities', $col)
            ));
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
