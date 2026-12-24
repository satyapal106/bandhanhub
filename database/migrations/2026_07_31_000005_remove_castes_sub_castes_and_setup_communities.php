<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Update Communities Table (add slug & unique index if missing)
        if (Schema::hasTable('communities')) {
            Schema::table('communities', function (Blueprint $table) {
                if (!Schema::hasColumn('communities', 'slug')) {
                    $table->string('slug')->nullable()->after('name');
                }
            });
        }

        // 2. Update Profiles Table
        if (Schema::hasTable('profiles')) {
            Schema::table('profiles', function (Blueprint $table) {
                if (!Schema::hasColumn('profiles', 'community_id')) {
                    $table->foreignId('community_id')->nullable()->after('religion')->constrained('communities')->nullOnDelete();
                }
                
                $columnsToDrop = [];
                if (Schema::hasColumn('profiles', 'caste_id')) $columnsToDrop[] = 'caste_id';
                if (Schema::hasColumn('profiles', 'caste')) $columnsToDrop[] = 'caste';
                if (Schema::hasColumn('profiles', 'sub_caste_id')) $columnsToDrop[] = 'sub_caste_id';
                if (Schema::hasColumn('profiles', 'sub_caste')) $columnsToDrop[] = 'sub_caste';

                if (!empty($columnsToDrop)) {
                    $table->dropColumn($columnsToDrop);
                }
            });
        }

        // 3. Update Partner Preferences Table
        if (Schema::hasTable('partner_preferences')) {
            Schema::table('partner_preferences', function (Blueprint $table) {
                $columnsToDrop = [];
                if (Schema::hasColumn('partner_preferences', 'caste_id')) $columnsToDrop[] = 'caste_id';
                if (Schema::hasColumn('partner_preferences', 'caste')) $columnsToDrop[] = 'caste';
                if (Schema::hasColumn('partner_preferences', 'sub_caste_id')) $columnsToDrop[] = 'sub_caste_id';
                if (Schema::hasColumn('partner_preferences', 'sub_caste')) $columnsToDrop[] = 'sub_caste';

                if (!empty($columnsToDrop)) {
                    $table->dropColumn($columnsToDrop);
                }
            });
        }

        // 4. Create Partner Preference Communities Pivot Table
        if (!Schema::hasTable('partner_preference_communities')) {
            Schema::create('partner_preference_communities', function (Blueprint $table) {
                $table->foreignId('partner_preference_id')->constrained('partner_preferences')->cascadeOnDelete();
                $table->foreignId('community_id')->constrained('communities')->cascadeOnDelete();
                $table->primary(['partner_preference_id', 'community_id']);
            });
        }

        // 5. Drop Obsolete Castes & Sub-Castes Tables
        Schema::dropIfExists('sub_castes');
        Schema::dropIfExists('castes');
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_preference_communities');
    }
};
