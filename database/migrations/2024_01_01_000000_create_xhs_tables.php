<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 50)->default('xiaohongshu');
            $table->string('account_id')->unique();
            $table->text('cookies');
            $table->string('nickname')->nullable();
            $table->string('avatar')->nullable();
            $table->string('uid')->nullable();
            $table->string('status', 20)->default('active');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index('platform');
            $table->index('status');
        });

        Schema::create('creators', function (Blueprint $table) {
            $table->id();
            $table->string('user_id')->unique();
            $table->string('sec_uid')->nullable();
            $table->string('short_user_id')->nullable();
            $table->string('nickname');
            $table->string('avatar')->nullable();
            $table->text('signature')->nullable();
            $table->string('ip_location')->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('follows_count')->nullable();
            $table->string('followers_count')->nullable();
            $table->string('likes_count')->nullable();
            $table->string('videos_count')->nullable();
            $table->tinyInteger('is_verified')->default(0);
            $table->string('tags')->nullable();
            $table->boolean('is_exported')->default(false);
            $table->timestamps();
            $table->index('nickname');
        });

        Schema::create('awemes', function (Blueprint $table) {
            $table->id();
            $table->string('aweme_id')->unique();
            $table->string('user_id')->nullable();
            $table->string('sec_uid')->nullable();
            $table->string('nickname')->nullable();
            $table->string('avatar')->nullable();
            $table->string('title')->nullable();
            $table->text('desc')->nullable();
            $table->string('type', 20)->default('normal');
            $table->string('cover_url')->nullable();
            $table->string('video_url')->nullable();
            $table->text('image_list')->nullable();
            $table->string('music_title')->nullable();
            $table->string('music_url')->nullable();
            $table->string('liked_count')->nullable();
            $table->string('comment_count')->nullable();
            $table->string('share_count')->nullable();
            $table->string('collect_count')->nullable();
            $table->string('ip_location')->nullable();
            $table->timestamp('publish_time')->nullable();
            $table->string('source_keyword')->nullable();
            $table->boolean('is_exported')->default(false);
            $table->string('phone')->nullable();
            $table->timestamps();
            $table->index('user_id');
            $table->index('source_keyword');
            $table->index('publish_time');
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->string('comment_id')->unique();
            $table->string('aweme_id');
            $table->string('user_id')->nullable();
            $table->string('nickname')->nullable();
            $table->string('avatar')->nullable();
            $table->text('content');
            $table->string('ip_location')->nullable();
            $table->string('liked_count')->default('0');
            $table->string('sub_comment_count')->default('0');
            $table->string('parent_comment_id')->nullable();
            $table->text('image_list')->nullable();
            $table->boolean('is_exported')->default(false);
            $table->boolean('is_crm')->default(false);
            $table->timestamp('create_time')->nullable();
            $table->timestamps();
            $table->index('aweme_id');
            $table->index('user_id');
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->uuid('task_id')->unique();
            $table->string('task_name');
            $table->string('platform', 50)->default('xiaohongshu');
            $table->string('crawl_type', 20);
            $table->string('status', 20)->default('pending');
            $table->json('parameters');
            $table->integer('progress')->default(0);
            $table->string('account_id')->nullable();
            $table->timestamp('start_time')->nullable();
            $table->timestamp('end_time')->nullable();
            $table->string('schedule_type', 20)->nullable();
            $table->boolean('schedule_enabled')->default(false);
            $table->timestamp('schedule_at')->nullable();
            $table->integer('schedule_interval_minutes')->nullable();
            $table->string('schedule_cron')->nullable();
            $table->timestamp('schedule_next_run')->nullable();
            $table->integer('runs_count')->default(0);
            $table->integer('max_runs')->nullable();
            $table->text('error')->nullable();
            $table->json('stats')->nullable();
            $table->timestamps();
            $table->index('status');
            $table->index('schedule_enabled');
        });

        Schema::create('task_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('task_id');
            $table->string('level', 20);
            $table->text('message');
            $table->timestamp('log_time')->useCurrent();
            $table->index('task_id');
        });

        Schema::create('keywords', function (Blueprint $table) {
            $table->id();
            $table->string('keyword')->unique();
            $table->string('status', 20)->default('active');
            $table->json('filters')->nullable();
            $table->boolean('notify_enabled')->default(true);
            $table->string('notify_channels')->nullable();
            $table->integer('match_count')->default(0);
            $table->timestamps();
        });

        Schema::create('monitor_entries', function (Blueprint $table) {
            $table->id();
            $table->string('user_id');
            $table->string('nickname');
            $table->string('avatar')->nullable();
            $table->string('last_aweme_id')->nullable();
            $table->timestamp('last_check_time')->nullable();
            $table->boolean('notify_enabled')->default(true);
            $table->json('notify_channels')->nullable();
            $table->timestamps();
            $table->unique('user_id');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('type', 50);
            $table->string('channel', 20);
            $table->string('recipient')->nullable();
            $table->json('payload');
            $table->string('status', 20)->default('pending');
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('monitor_entries');
        Schema::dropIfExists('keywords');
        Schema::dropIfExists('task_logs');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('awemes');
        Schema::dropIfExists('creators');
        Schema::dropIfExists('accounts');
    }
};