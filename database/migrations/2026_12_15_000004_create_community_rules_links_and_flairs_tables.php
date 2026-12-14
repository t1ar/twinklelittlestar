<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table): void {
            $table->boolean('require_post_flair')->default(false);
        });

        Schema::create('community_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_id')->constrained('communities')->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['community_id', 'position']);
        });

        Schema::create('community_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_id')->constrained('communities')->cascadeOnDelete();
            $table->string('label', 60);
            $table->string('url', 500);
            $table->string('style', 20)->default('outline');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['community_id', 'position']);
        });

        Schema::create('community_flairs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_id')->constrained('communities')->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('color', 20)->default('gold');
            $table->boolean('is_mod_only')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['community_id', 'name']);
            $table->index(['community_id', 'position']);
        });

        Schema::table('posts', function (Blueprint $table): void {
            $table->foreignId('flair_id')->nullable()->constrained('community_flairs')->nullOnDelete();
            $table->index(['community_id', 'flair_id']);
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropIndex(['community_id', 'flair_id']);
            $table->dropConstrainedForeignId('flair_id');
        });

        Schema::dropIfExists('community_flairs');
        Schema::dropIfExists('community_links');
        Schema::dropIfExists('community_rules');

        Schema::table('communities', function (Blueprint $table): void {
            $table->dropColumn('require_post_flair');
        });
    }
};
