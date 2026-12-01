<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('phone', 40)->nullable();
            $t->text('notes')->nullable(); // Internal: never shown in the portal.
            $t->boolean('portal_enabled')->default(true);
            $t->timestamps();
        });

        // One accounts table so there is one sign-in page.
        Schema::table('users', function (Blueprint $t) {
            $t->string('type', 10)->default('staff')->index();
            $t->foreignId('client_id')->nullable()->constrained()->restrictOnDelete();
        });

        Schema::table('projects', function (Blueprint $t) {
            $t->foreignId('client_id')->nullable()->constrained()->restrictOnDelete();
            $t->boolean('portal_visible')->default(false);
            $t->text('portal_summary')->nullable();
        });

        Schema::create('project_updates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('title', 160);
            $t->text('body');
            $t->unsignedTinyInteger('progress')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('deliverables', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('title', 160);
            $t->text('description')->nullable();
            $t->string('status', 20)->default('draft')->index();
            $t->unsignedInteger('revision')->default(1);
            $t->timestamp('submitted_at')->nullable();
            $t->timestamps();
        });

        Schema::create('deliverable_decisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('deliverable_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('revision');
            $t->string('decision', 20);
            $t->text('comment')->nullable();
            $t->timestamps();
        });

        Schema::create('portal_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('path');
            $t->string('original_name');
            $t->unsignedBigInteger('size');
            $t->boolean('shared')->default(false);
            $t->timestamps();
        });

        Schema::create('portal_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->text('body');
            $t->timestamps();
        });

        $grants = [
            'system-administrator' => ['clients.manage' => 'company', 'clients.view' => 'company'],
            'managing-director' => ['clients.manage' => 'company', 'clients.view' => 'company', 'projects.portal' => 'company'],
            'sales' => ['clients.manage' => 'company', 'clients.view' => 'company'],
            'ceo' => ['clients.view' => 'company'],
            'project-manager' => ['clients.view' => 'company', 'projects.portal' => 'own'],
        ];

        foreach ($grants as $slug => $permissions) {
            if ($roleId = DB::table('roles')->where('slug', $slug)->value('id')) {
                foreach ($permissions as $permission => $scope) {
                    DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission' => $permission, 'scope' => $scope]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['portal_messages', 'portal_files', 'deliverable_decisions', 'deliverables', 'project_updates'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('projects', function (Blueprint $t) {
            $t->dropConstrainedForeignId('client_id');
            $t->dropColumn(['portal_visible', 'portal_summary']);
        });

        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('client_id');
            $t->dropIndex(['type']);
            $t->dropColumn('type');
        });

        Schema::dropIfExists('clients');
    }
};
