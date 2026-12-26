<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_sections', function (Blueprint $t) {
            $t->string('key', 40)->primary();
            $t->json('data');
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('content_versions', function (Blueprint $t) {
            $t->id();
            $t->string('key', 40)->index();
            $t->json('data');
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->string('email', 190);
            $t->string('service', 160)->nullable();
            $t->text('message');
            $t->string('status', 20)->default('new')->index();
            $t->text('notes')->nullable();
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });

        // Installations seeded before these abilities existed.
        foreach (['system-administrator', 'managing-director', 'marketing'] as $slug) {
            $roleId = DB::table('roles')->where('slug', $slug)->value('id');

            if ($roleId) {
                foreach (['website.manage', 'messages.view', 'messages.manage'] as $permission) {
                    DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission' => $permission, 'scope' => 'company']);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['contact_messages', 'content_versions', 'site_sections'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
