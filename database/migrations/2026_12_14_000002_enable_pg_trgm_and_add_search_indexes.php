<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        DB::statement('CREATE INDEX IF NOT EXISTS communities_name_trgm_idx ON communities USING gin (name gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS communities_slug_trgm_idx ON communities USING gin (slug gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS communities_description_trgm_idx ON communities USING gin (description gin_trgm_ops)');

        DB::statement('CREATE INDEX IF NOT EXISTS users_name_trgm_idx ON users USING gin (name gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS users_username_trgm_idx ON users USING gin (username gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS users_bio_trgm_idx ON users USING gin (bio gin_trgm_ops)');

        DB::statement('CREATE INDEX IF NOT EXISTS posts_title_trgm_idx ON posts USING gin (title gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS posts_body_trgm_idx ON posts USING gin (body gin_trgm_ops)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS communities_name_trgm_idx');
        DB::statement('DROP INDEX IF EXISTS communities_slug_trgm_idx');
        DB::statement('DROP INDEX IF EXISTS communities_description_trgm_idx');

        DB::statement('DROP INDEX IF EXISTS users_name_trgm_idx');
        DB::statement('DROP INDEX IF EXISTS users_username_trgm_idx');
        DB::statement('DROP INDEX IF EXISTS users_bio_trgm_idx');

        DB::statement('DROP INDEX IF EXISTS posts_title_trgm_idx');
        DB::statement('DROP INDEX IF EXISTS posts_body_trgm_idx');
    }
};
