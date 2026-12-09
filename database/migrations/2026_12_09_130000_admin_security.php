<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Admin login security: 2FA columns, failed-login log and blocked IPs. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();          // encrypted (model cast)
            $table->text('two_factor_recovery_codes')->nullable();  // encrypted list of SHA-256 hashes
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->timestamp('password_changed_at')->nullable();
        });

        Schema::create('login_failures', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45)->index();
            $table->string('email', 150)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('kind', 20)->default('password'); // password | two_factor | passkey
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('blocked_ips', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45)->unique();
            $table->string('reason', 255)->nullable();
            $table->unsignedInteger('failures')->default(0);
            $table->timestamp('blocked_until')->nullable();
            $table->boolean('permanent')->default(false);
            $table->timestamp('notified_at')->nullable();
            $table->unsignedSmallInteger('threat_score')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_ips');
        Schema::dropIfExists('login_failures');
        Schema::table('admin_users', fn (Blueprint $table) => $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'password_changed_at']));
    }
};
