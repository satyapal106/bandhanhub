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
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id')->nullable()->index();
            $table->string('recipient', 20)->index();
            $table->string('sender', 20)->nullable();
            $table->text('message');
            $table->string('dlt_content_id')->nullable();
            $table->integer('status_code')->nullable();
            $table->string('status', 50)->default('PENDING')->index();
            $table->text('description')->nullable();
            $table->integer('pdu')->default(1);
            $table->timestamp('delivered_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
