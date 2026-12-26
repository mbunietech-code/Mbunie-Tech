<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_workflows', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('request_type', 30)->index();
            $t->foreignId('department_id')->nullable()->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('min_amount_minor')->nullable();
            $t->unsignedBigInteger('max_amount_minor')->nullable();
            $t->foreignId('fallback_role_id')->nullable()->constrained('roles')->nullOnDelete();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        // Steps sharing a position run in parallel; positions run in order.
        Schema::create('approval_steps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('approval_workflow_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('position');
            $t->string('name');
            $t->string('approver_type', 20);
            $t->foreignId('role_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $t->unsignedInteger('escalate_after_hours')->nullable();
            $t->timestamps();
        });

        Schema::create('approval_requests', function (Blueprint $t) {
            $t->id();
            $t->string('request_type', 30)->index();
            $t->string('title');
            $t->text('details')->nullable();
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('amount_minor')->nullable();
            $t->foreignId('approval_workflow_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20)->index();
            $t->string('issue')->nullable();
            $t->unsignedInteger('current_position')->nullable();
            $t->unsignedInteger('revision')->default(1);
            $t->timestamps();
            $t->index(['subject_type', 'subject_id']);
        });

        // Snapshot of each step per revision: this table is the approval history.
        Schema::create('approval_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('approval_request_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('revision');
            $t->unsignedInteger('position');
            $t->string('name');
            $t->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('role_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20)->index();
            $t->unsignedInteger('escalate_after_hours')->nullable();
            $t->timestamp('activated_at')->nullable();
            $t->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('on_behalf_of')->nullable()->constrained('users')->nullOnDelete();
            $t->text('comment')->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
        });

        Schema::create('delegations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $t->date('starts_on');
            $t->date('ends_on');
            $t->timestamps();
        });

        Schema::create('leave_types', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->decimal('days_per_year', 5, 1)->default(0);
            $t->boolean('allow_negative')->default(false);
            $t->boolean('requires_hr')->default(false);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('leave_balances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('leave_type_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('year');
            $t->decimal('entitled_days', 5, 1);
            $t->decimal('used_days', 5, 1)->default(0);
            $t->timestamps();
            $t->unique(['user_id', 'leave_type_id', 'year']);
        });

        Schema::create('leave_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('leave_type_id')->constrained()->restrictOnDelete();
            $t->date('start_on');
            $t->date('end_on');
            $t->decimal('days', 5, 1);
            $t->text('reason')->nullable();
            $t->string('status', 20)->index();
            $t->timestamps();
        });

        Schema::create('expense_claims', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('title');
            $t->text('description')->nullable();
            $t->unsignedBigInteger('amount_minor');
            $t->string('currency', 3);
            $t->date('spent_on');
            $t->string('status', 20)->index();
            // Recording a payment never moves money; it stores proof of one.
            $t->timestamp('paid_at')->nullable();
            $t->string('payment_reference')->nullable()->unique();
            $t->foreignId('paid_recorded_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['expense_claims', 'leave_requests', 'leave_balances', 'leave_types', 'delegations',
            'approval_assignments', 'approval_requests', 'approval_steps', 'approval_workflows'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
