<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('horoscope_details')) {
            Schema::create('horoscope_details', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->string('birth_time', 20)->nullable();
                $table->string('birth_place', 150)->nullable();
                $table->string('rashi', 50)->nullable();
                $table->string('nakshatra', 50)->nullable();
                $table->string('manglik', 30)->nullable(); // yes, no, dont_know
                $table->string('gotra', 100)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('horoscope_details');
    }
};
