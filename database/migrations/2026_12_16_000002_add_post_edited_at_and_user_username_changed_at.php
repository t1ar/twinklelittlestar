<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->timestamp('edited_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('username_changed_at')->nullable();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS users_username_lower_unique ON users (LOWER(username))');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS users_username_lower_unique');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('username_changed_at');
        });

        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn('edited_at');
        });
    }
};
