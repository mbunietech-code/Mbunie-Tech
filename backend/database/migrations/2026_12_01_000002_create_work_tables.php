<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('client_name')->nullable();
            $t->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('manager_user_id')->constrained('users')->restrictOnDelete();
            $t->string('status', 20)->default('planned')->index();
            $t->string('health', 20)->default('on_track');
            $t->date('start_on')->nullable();
            $t->date('due_on')->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });

        Schema::create('project_members', function (Blueprint $t) {
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['project_id', 'user_id']);
        });

        Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->restrictOnDelete();
            $t->string('title');
            $t->text('description')->nullable();
            $t->text('completion_criteria')->nullable();
            $t->foreignId('assignee_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('creator_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('priority', 10)->default('medium');
            $t->string('status', 20)->default('backlog')->index();
            $t->string('blocked_from', 20)->nullable();
            $t->text('status_reason')->nullable();
            $t->date('start_on')->nullable();
            $t->date('due_on')->nullable()->index();
            $t->decimal('estimate_hours', 7, 2)->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('task_participants', function (Blueprint $t) {
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 15);
            $t->primary(['task_id', 'user_id', 'kind']);
        });

        Schema::create('task_dependencies', function (Blueprint $t) {
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('depends_on_id')->constrained('tasks')->cascadeOnDelete();
            $t->primary(['task_id', 'depends_on_id']);
        });

        Schema::create('checklist_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->string('label');
            $t->boolean('done')->default(false);
            $t->timestamps();
        });

        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('path');
            $t->string('original_name');
            $t->string('mime', 120);
            $t->unsignedBigInteger('size');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['attachments', 'comments', 'checklist_items', 'task_dependencies', 'task_participants',
            'tasks', 'project_members', 'projects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
