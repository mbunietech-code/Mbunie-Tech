<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MySQL indexes foreign keys by itself; PostgreSQL and SQLite do not. Add an
 * index wherever a foreign key has none, so joins and relation loads stay fast.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (Schema::getTables(Schema::getCurrentSchemaName()) as $table) {
            $name = $table['name'];
            $leading = array_map(fn (array $index) => $index['columns'][0] ?? null, Schema::getIndexes($name));

            foreach (Schema::getForeignKeys($name) as $key) {
                $column = $key['columns'][0];
                if (! in_array($column, $leading, true)) {
                    Schema::table($name, fn (Blueprint $t) => $t->index($column, "idx_fk_{$name}_{$column}"));
                    $leading[] = $column;
                }
            }
        }

        // The Clients page counts by type and date.
        Schema::table('users', function (Blueprint $t) {
            $t->index(['type', 'created_at'], 'idx_users_type_created');
            $t->index(['type', 'last_login_at'], 'idx_users_type_login');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropIndex('idx_users_type_created');
            $t->dropIndex('idx_users_type_login');
        });

        // MySQL keeps at least one index per foreign key, and never needed ours.
        foreach (Schema::getTables(Schema::getCurrentSchemaName()) as $table) {
            foreach (Schema::getIndexes($table['name']) as $index) {
                if (str_starts_with($index['name'], 'idx_fk_')) {
                    Schema::table($table['name'], fn (Blueprint $t) => $t->dropIndex($index['name']));
                }
            }
        }
    }
};
