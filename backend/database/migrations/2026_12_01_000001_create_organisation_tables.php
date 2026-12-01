<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('status', 20)->default('active')->index();
            $t->timestamp('last_login_at')->nullable();
        });

        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('code', 20)->unique();
            $t->foreignId('head_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });

        Schema::create('positions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('department_id')->constrained()->restrictOnDelete();
            $t->string('title');
            $t->timestamps();
            $t->unique(['department_id', 'title']);
        });

        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $t->string('employee_no', 30)->unique();
            $t->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('manager_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('phone', 40)->nullable();
            $t->string('employment_status', 20)->default('onboarding')->index();
            $t->date('hired_on')->nullable();
            $t->date('probation_ends_on')->nullable();
            $t->date('contract_ends_on')->nullable();
            $t->date('ended_on')->nullable();
            $t->timestamps();
        });

        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('slug')->unique();
            $t->string('description')->nullable();
            $t->timestamps();
        });

        // Default deny: a permission exists for a user only through a row here.
        Schema::create('role_permissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->string('permission', 80);
            $t->string('scope', 20);
            $t->unique(['role_id', 'permission', 'scope']);
        });

        Schema::create('role_user', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['role_id', 'user_id']);
        });

        Schema::create('invitations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('token_hash', 64)->unique();
            $t->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('expires_at');
            $t->timestamp('accepted_at')->nullable();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });

        Schema::create('audit_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 80)->index();
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('changes')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->index();
            $t->index(['subject_type', 'subject_id']);
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        // One row per reminder ever sent, so job retries cannot send it twice.
        Schema::create('reminder_log', function (Blueprint $t) {
            $t->string('dedupe_key')->primary();
            $t->timestamp('sent_at');
        });

        Schema::create('offboardings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->restrictOnDelete();
            $t->foreignId('started_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('successor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->date('effective_on');
            $t->text('reason')->nullable();
            $t->unsignedInteger('tasks_transferred')->default(0);
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['offboardings', 'reminder_log', 'notifications', 'audit_events', 'settings', 'invitations',
            'role_user', 'role_permissions', 'roles', 'employees', 'positions', 'departments'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $t) {
            $t->dropIndex(['status']);
            $t->dropColumn(['status', 'last_login_at']);
        });
    }
};
