<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->jsonb('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_notifiable_read_idx');
            $table->index(['notifiable_type', 'notifiable_id', 'created_at'], 'notifications_notifiable_created_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('last_login_ip', 45)->nullable();
            $table->string('last_login_user_agent', 512)->nullable();
            $table->boolean('notify_social')->default(true);
            $table->boolean('notify_community')->default(true);
            $table->boolean('notify_mod_queue')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'last_login_ip',
                'last_login_user_agent',
                'notify_social',
                'notify_community',
                'notify_mod_queue',
            ]);
        });

        Schema::dropIfExists('notifications');
    }
};
