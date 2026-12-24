<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_verified_profile')->default(true)->change();
        });

        // Auto verify all existing users
        DB::table('users')->update(['is_verified_profile' => true]);
    }

    public function down(): void
    {
    }
};
