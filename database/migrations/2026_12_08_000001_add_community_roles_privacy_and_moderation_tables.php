<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $table->string('visibility', 20)->default('public')->index();
            $table->boolean('require_post_approval')->default(false);
        });

        DB::table('community_user')->where('role', 'mod')->update(['role' => 'admin']);
        DB::table('community_user')->where('role', 'member')->update(['role' => 'user']);

        Schema::table('community_user', function (Blueprint $table) {
            $table->string('role')->default('user')->change();
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->string('status', 20)->default('approved');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->index(['community_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('community_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_id')->index()->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->string('color', 20)->default('gold');
            $table->boolean('delete_posts')->default(false);
            $table->boolean('delete_comments')->default(false);
            $table->boolean('kick_members')->default(false);
            $table->boolean('ban_members')->default(false);
            $table->boolean('approve_posts')->default(false);
            $table->boolean('manage_join_requests')->default(false);
            $table->timestamps();

            $table->unique(['community_id', 'name']);
        });

        Schema::create('community_role_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_role_id')->index()->constrained('community_roles')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['community_role_id', 'user_id']);
        });

        Schema::create('community_bans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('banned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['community_id', 'user_id']);
        });

        Schema::create('community_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['community_id', 'user_id']);
            $table->index(['community_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_join_requests');
        Schema::dropIfExists('community_bans');
        Schema::dropIfExists('community_role_user');
        Schema::dropIfExists('community_roles');

        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['community_id', 'status']);
            $table->dropIndex(['status', 'created_at']);
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['status', 'reviewed_at', 'rejection_reason']);
        });

        DB::table('community_user')->where('role', 'admin')->update(['role' => 'mod']);
        DB::table('community_user')->where('role', 'user')->update(['role' => 'member']);

        Schema::table('community_user', function (Blueprint $table) {
            $table->string('role')->default('member')->change();
        });

        Schema::table('communities', function (Blueprint $table) {
            $table->dropIndex(['visibility']);
            $table->dropColumn(['visibility', 'require_post_approval']);
        });
    }
};
