<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('nakshatras');
        Schema::dropIfExists('rashis');
        Schema::dropIfExists('property_types');
    }

    public function down(): void
    {
    }
};
