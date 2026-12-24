<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'public_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('public_id', 26)->nullable()->unique()->after('id');
            });

            // Backfill existing user records with unpredictable random strings
            $users = DB::table('users')->whereNull('public_id')->get(['id']);
            foreach ($users as $user) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['public_id' => Str::random(12)]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'public_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('public_id');
            });
        }
    }
};
