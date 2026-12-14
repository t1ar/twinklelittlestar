<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_developer')->default(false);
            $table->timestamp('site_banned_at')->nullable();
            $table->timestamp('site_ban_expires_at')->nullable();
            $table->text('site_ban_reason')->nullable();
            $table->foreignId('site_banned_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index('is_developer');
            $table->index('site_banned_at');
        });

        Schema::create('developer_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80)->index();
            $table->string('target_type', 80)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_label', 255)->nullable();
            $table->foreignId('community_id')->nullable()->constrained()->nullOnDelete();
            $table->jsonb('details')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('developer_audit_logs');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_developer']);
            $table->dropIndex(['site_banned_at']);
            $table->dropConstrainedForeignId('site_banned_by');
            $table->dropColumn([
                'is_developer',
                'site_banned_at',
                'site_ban_expires_at',
                'site_ban_reason',
            ]);
        });
    }
};
