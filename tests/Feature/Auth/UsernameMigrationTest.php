<?php

namespace Tests\Feature\Auth;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UsernameMigrationTest extends TestCase
{
    public function test_existing_users_receive_unique_usernames_from_their_names(): void
    {
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        $firstId = DB::table('users')->insertGetId(['name' => 'Existing User']);
        $secondId = DB::table('users')->insertGetId(['name' => 'Existing User']);

        $migration = require database_path('migrations/2026_12_02_000000_add_username_to_users_table.php');
        $migration->up();

        $this->assertSame(
            ['existing-user-'.$firstId, 'existing-user-'.$secondId],
            DB::table('users')->orderBy('id')->pluck('username')->all(),
        );

        $migration->down();

        $this->assertFalse(Schema::hasColumn('users', 'username'));
    }
}
