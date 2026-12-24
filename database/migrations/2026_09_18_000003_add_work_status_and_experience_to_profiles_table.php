<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('profiles')) {
            Schema::table('profiles', function (Blueprint $table) {
                if (!Schema::hasColumn('profiles', 'work_status')) {
                    $table->string('work_status', 50)->nullable()->after('profession');
                }
                if (!Schema::hasColumn('profiles', 'work_experience')) {
                    $table->string('work_experience', 50)->nullable()->after('work_status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('profiles')) {
            Schema::table('profiles', function (Blueprint $table) {
                if (Schema::hasColumn('profiles', 'work_status')) {
                    $table->dropColumn('work_status');
                }
                if (Schema::hasColumn('profiles', 'work_experience')) {
                    $table->dropColumn('work_experience');
                }
            });
        }
    }
};
