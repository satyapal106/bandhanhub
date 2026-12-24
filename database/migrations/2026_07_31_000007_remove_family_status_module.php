<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('family_details')) {
            Schema::table('family_details', function (Blueprint $table) {
                if (Schema::hasColumn('family_details', 'family_status')) {
                    $table->dropColumn('family_status');
                }
            });
        }

        Schema::dropIfExists('family_statuses');
    }

    public function down(): void
    {
        //
    }
};
