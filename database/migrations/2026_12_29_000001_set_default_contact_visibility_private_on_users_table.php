<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Default contact_visibility to 'private' so mobile number & email remain hidden
     * for newly registered users unless they explicitly choose to display them.
     */
    public function up(): void
    {
        if (Schema::hasColumn('users', 'contact_visibility')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('contact_visibility')->default('private')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'contact_visibility')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('contact_visibility')->default('accepted_interest')->change();
            });
        }
    }
};
