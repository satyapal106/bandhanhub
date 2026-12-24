<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('states')) {
            Schema::table('states', function (Blueprint $table) {
                try {
                    $table->index(['country_id', 'name'], 'states_country_name_idx');
                } catch (\Throwable $e) {}
            });
        }

        if (Schema::hasTable('cities')) {
            Schema::table('cities', function (Blueprint $table) {
                try {
                    $table->index(['state_id', 'name'], 'cities_state_name_idx');
                } catch (\Throwable $e) {}
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('states')) {
            Schema::table('states', function (Blueprint $table) {
                try {
                    $table->dropIndex('states_country_name_idx');
                } catch (\Throwable $e) {}
            });
        }

        if (Schema::hasTable('cities')) {
            Schema::table('cities', function (Blueprint $table) {
                try {
                    $table->dropIndex('cities_state_name_idx');
                } catch (\Throwable $e) {}
            });
        }
    }
};
