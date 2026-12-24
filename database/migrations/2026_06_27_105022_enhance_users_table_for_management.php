<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('status')->default('active')->after('is_active');
            $table->boolean('kyc_verified')->default(false)->after('status');
            $table->boolean('admin_verified')->default(false)->after('kyc_verified');
            $table->boolean('is_fake')->default(false)->after('admin_verified');
            $table->string('fake_reason')->nullable()->after('is_fake');
            $table->unsignedBigInteger('fake_marked_by')->nullable()->after('fake_reason');
            $table->timestamp('fake_marked_at')->nullable()->after('fake_marked_by');
            
            if (!Schema::hasColumn('users', 'deleted_at')) {
                $table->softDeletes();
            }

            $table->foreign('fake_marked_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['fake_marked_by']);
            $table->dropColumn([
                'status', 'kyc_verified', 'admin_verified', 
                'is_fake', 'fake_reason', 'fake_marked_by', 'fake_marked_at'
            ]);
            if (Schema::hasColumn('users', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
