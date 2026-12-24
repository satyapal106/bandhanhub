<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('education_fields', function (Blueprint $table) {
            $table->foreignId('qualification_id')->nullable()->after('id')->constrained('qualifications')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('education_fields', function (Blueprint $table) {
            $table->dropForeign(['qualification_id']);
            $table->dropColumn('qualification_id');
        });
    }
};
