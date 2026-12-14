<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table): void {
            $table->boolean('allow_polls')->default(true);
            $table->boolean('allow_tierlists')->default(true);
        });

        Schema::create('polls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('question', 300)->nullable();
            $table->boolean('allow_multiple')->default(false);
            $table->timestamp('closes_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('poll_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->string('label', 120);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['poll_id', 'position']);
        });

        Schema::create('poll_votes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('poll_option_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['poll_option_id', 'user_id']);
            $table->index(['poll_id', 'user_id']);
        });

        Schema::create('tier_lists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('title', 200)->nullable();
            $table->foreignId('remixed_from_post_id')->nullable()->constrained('posts')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tier_list_tiers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tier_list_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40);
            $table->string('color', 20)->default('slate');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['tier_list_id', 'position']);
        });

        Schema::create('tier_list_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tier_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tier_list_tier_id')->nullable()->constrained('tier_list_tiers')->nullOnDelete();
            $table->string('label', 80)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['tier_list_id', 'tier_list_tier_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tier_list_items');
        Schema::dropIfExists('tier_list_tiers');
        Schema::dropIfExists('tier_lists');
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('poll_options');
        Schema::dropIfExists('polls');

        Schema::table('communities', function (Blueprint $table): void {
            $table->dropColumn(['allow_polls', 'allow_tierlists']);
        });
    }
};
