<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('moderation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('community_id')->nullable()->constrained()->nullOnDelete();
            $table->string('content_type', 40)->index();
            $table->string('driver', 20);
            $table->string('decision', 20)->index();
            $table->jsonb('categories')->nullable();
            $table->jsonb('scores')->nullable();
            $table->decimal('max_score', 5, 4)->nullable();
            $table->string('excerpt', 240)->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_events');
    }
};
