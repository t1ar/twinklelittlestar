<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table): void {
            $table->boolean('allow_comment_images')->default(true);
        });

        Schema::table('comments', function (Blueprint $table): void {
            $table->text('body')->nullable()->change();
            $table->string('image_path', 255)->nullable();
            $table->string('image_thumb_path', 255)->nullable();
            $table->unsignedInteger('image_width')->nullable();
            $table->unsignedInteger('image_height')->nullable();
        });
    }

    public function down(): void
    {
        DB::table('comments')->whereNull('body')->update(['body' => '']);

        Schema::table('comments', function (Blueprint $table): void {
            $table->text('body')->nullable(false)->change();
            $table->dropColumn([
                'image_path',
                'image_thumb_path',
                'image_width',
                'image_height',
            ]);
        });

        Schema::table('communities', function (Blueprint $table): void {
            $table->dropColumn('allow_comment_images');
        });
    }
};
