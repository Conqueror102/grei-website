<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('admin_role')->nullable()->index();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('admin_access_version')->default(1);
            $table->text('app_authentication_secret')->nullable();
            $table->text('app_authentication_recovery_codes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['admin_role', 'is_active', 'admin_access_version', 'app_authentication_secret', 'app_authentication_recovery_codes']);
        });
    }
};
