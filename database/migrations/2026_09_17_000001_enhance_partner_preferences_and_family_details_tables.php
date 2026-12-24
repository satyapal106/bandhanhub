<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add family_location to family_details table
        if (Schema::hasTable('family_details')) {
            Schema::table('family_details', function (Blueprint $table) {
                if (!Schema::hasColumn('family_details', 'family_location')) {
                    $table->string('family_location', 150)->nullable()->after('native_place');
                }
            });
        }

        // 2. Add missing structured columns and priority metadata to partner_preferences table
        if (Schema::hasTable('partner_preferences')) {
            Schema::table('partner_preferences', function (Blueprint $table) {
                if (!Schema::hasColumn('partner_preferences', 'mother_tongue')) {
                    $table->text('mother_tongue')->nullable()->after('religion');
                }
                if (!Schema::hasColumn('partner_preferences', 'industry')) {
                    $table->text('industry')->nullable()->after('profession');
                }
                if (!Schema::hasColumn('partner_preferences', 'family_type')) {
                    $table->string('family_type', 50)->nullable()->after('drinking');
                }
                if (!Schema::hasColumn('partner_preferences', 'family_values')) {
                    $table->string('family_values', 50)->nullable()->after('family_type');
                }
                if (!Schema::hasColumn('partner_preferences', 'preferred_countries')) {
                    $table->text('preferred_countries')->nullable()->after('country');
                }
                if (!Schema::hasColumn('partner_preferences', 'preferred_states')) {
                    $table->text('preferred_states')->nullable()->after('state');
                }
                if (!Schema::hasColumn('partner_preferences', 'preferred_cities')) {
                    $table->text('preferred_cities')->nullable()->after('city');
                }
                if (!Schema::hasColumn('partner_preferences', 'priorities')) {
                    $table->json('priorities')->nullable()->after('about_match');
                }
            });
        }

        // 3. Add performance indexes for profiles table
        if (Schema::hasTable('profiles')) {
            Schema::table('profiles', function (Blueprint $table) {
                try {
                    $table->index(['religion', 'marital_status'], 'profiles_rel_mar_idx');
                } catch (\Throwable $e) {}
                try {
                    $table->index(['country', 'state', 'city'], 'profiles_loc_idx');
                } catch (\Throwable $e) {}
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('family_details')) {
            Schema::table('family_details', function (Blueprint $table) {
                if (Schema::hasColumn('family_details', 'family_location')) {
                    $table->dropColumn('family_location');
                }
            });
        }

        if (Schema::hasTable('partner_preferences')) {
            Schema::table('partner_preferences', function (Blueprint $table) {
                $table->dropColumn([
                    'mother_tongue', 'industry', 'family_type',
                    'family_values', 'preferred_countries', 'preferred_states',
                    'preferred_cities', 'priorities'
                ]);
            });
        }
    }
};
