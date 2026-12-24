<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('kyc_documents');

        if (Schema::hasColumn('users', 'kyc_verified')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('kyc_verified');
            });
        }
    }

    public function down(): void
    {
    }
};
