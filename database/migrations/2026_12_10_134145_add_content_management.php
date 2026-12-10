<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_pages', function (Blueprint $t): void {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->json('content');
            $t->timestamps();
        });
        foreach (['properties', 'projects', 'stays', 'site_pages'] as $table) {
            Schema::table($table, function (Blueprint $t): void {
                $t->json('draft_data')->nullable();
                $t->unsignedInteger('lock_version')->default(1);
                $t->boolean('is_published')->default(true)->index();
                $t->timestamp('archived_at')->nullable();
                $t->timestamp('published_at')->nullable();
                $t->string('seo_title')->nullable();
                $t->string('seo_description', 500)->nullable();
                $t->string('share_image')->nullable();
            });
        }
        foreach (['home' => 'Home', 'about' => 'Company', 'real-estate' => 'Real estate', 'interiors' => 'Interiors', 'stays' => 'Stays', 'contact' => 'Contact', 'book' => 'Consultations'] as $slug => $title) {
            DB::table('site_pages')->insert(['slug' => $slug, 'title' => $title, 'content' => '{}', 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::create('content_revisions', function (Blueprint $t): void {
            $t->id();
            $t->string('content_type');
            $t->unsignedBigInteger('content_id');
            $t->json('data');
            $t->string('event');
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['content_type', 'content_id']);
        });
        Schema::create('slug_redirects', function (Blueprint $t): void {
            $t->id();
            $t->string('content_type');
            $t->unsignedBigInteger('content_id');
            $t->string('slug');
            $t->timestamps();
            $t->unique(['content_type', 'slug']);
        });
        Schema::create('media_assets', function (Blueprint $t): void {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('name');
            $t->string('alt', 300);
            $t->string('path');
            $t->unsignedInteger('width');
            $t->unsignedInteger('height');
            $t->unsignedInteger('bytes');
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('media_usages', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $t->string('content_type');
            $t->unsignedBigInteger('content_id');
            $t->string('scope');
            $t->unique(['media_asset_id', 'content_type', 'content_id', 'scope'], 'media_usage_unique');
            $t->index(['content_type', 'content_id', 'scope']);
        });
        Schema::create('site_settings', function (Blueprint $t): void {
            $t->id();
            $t->json('data');
            $t->unsignedInteger('lock_version')->default(1);
            $t->timestamps();
        });
        DB::table('site_settings')->insert(['id' => 1, 'data' => '{}', 'created_at' => now(), 'updated_at' => now()]);
        Schema::table('enquiries', function (Blueprint $t): void {
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('follow_up_at')->nullable()->index();
            $t->unsignedInteger('lock_version')->default(1);
            $t->string('notification_status')->default('pending')->index();
            $t->unsignedInteger('notification_attempts')->default(0);
            $t->timestamp('notification_sent_at')->nullable();
        });
        Schema::create('enquiry_notes', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('enquiry_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('body');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiry_notes');
        Schema::table('enquiries', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('assigned_to');
            $t->dropColumn(['follow_up_at', 'lock_version', 'notification_status', 'notification_attempts', 'notification_sent_at']);
        });
        foreach (['site_settings', 'media_usages', 'media_assets', 'slug_redirects', 'content_revisions'] as $table) {
            Schema::dropIfExists($table);
        }
        foreach (['properties', 'projects', 'stays', 'site_pages'] as $table) {
            Schema::table($table, function (Blueprint $t): void {
                $t->dropColumn(['draft_data', 'lock_version', 'is_published', 'archived_at', 'published_at', 'seo_title', 'seo_description', 'share_image']);
            });
        }
        Schema::dropIfExists('site_pages');
    }
};
