<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('profiles', 'height_cm')) {
                $table->unsignedSmallInteger('height_cm')->nullable()->index()->after('height');
            }
        });

        Schema::table('partner_preferences', function (Blueprint $table) {
            if (!Schema::hasColumn('partner_preferences', 'height_from_cm')) {
                $table->unsignedSmallInteger('height_from_cm')->nullable()->index()->after('height_from');
            }
            if (!Schema::hasColumn('partner_preferences', 'height_to_cm')) {
                $table->unsignedSmallInteger('height_to_cm')->nullable()->index()->after('height_to');
            }
        });

        // Convert existing profile height strings to height_cm
        try {
            $profiles = DB::table('profiles')->whereNotNull('height')->get();
            foreach ($profiles as $profile) {
                $cm = $this->parseHeightToCm($profile->height);
                if ($cm) {
                    DB::table('profiles')->where('id', $profile->id)->update(['height_cm' => $cm]);
                }
            }

            $preferences = DB::table('partner_preferences')->get();
            foreach ($preferences as $pref) {
                $fromCm = $this->parseHeightToCm($pref->height_from);
                $toCm   = $this->parseHeightToCm($pref->height_to);

                $update = [];
                if ($fromCm) $update['height_from_cm'] = $fromCm;
                if ($toCm)   $update['height_to_cm']   = $toCm;

                if (!empty($update)) {
                    DB::table('partner_preferences')->where('id', $pref->id)->update($update);
                }
            }
        } catch (\Throwable $e) {
            // Log error and allow migration to complete cleanly without failing
            logger()->error('Error parsing height_cm during migration: ' . $e->getMessage());
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn('height_cm');
        });

        Schema::table('partner_preferences', function (Blueprint $table) {
            $table->dropColumn(['height_from_cm', 'height_to_cm']);
        });
    }

    private function parseHeightToCm(?string $heightStr): ?int
    {
        if (empty($heightStr)) return null;

        $str = strtolower(trim($heightStr));

        // Direct cm
        if (preg_match('/^(\d{2,3})\s*(cm)?$/i', $str, $m)) {
            $val = (int) $m[1];
            if ($val >= 100 && $val <= 250) return $val;
        }

        // Feet and Inches e.g. "5'2"", "5ft 2in", "5 ft 2 in", "5'2"
        if (preg_match('/^(\d)\s*(?:\'|ft|feet)\s*(\d{1,2})?\s*(?:"|in|inches)?$/i', $str, $m)) {
            $feet = (int) $m[1];
            $inches = isset($m[2]) ? (int) $m[2] : 0;
            $totalInches = ($feet * 12) + $inches;
            $cm = (int) round($totalInches * 2.54);
            if ($cm >= 100 && $cm <= 250) return $cm;
        }

        return null;
    }
};
