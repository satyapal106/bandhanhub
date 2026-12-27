<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('site_settings')->where('key', 'referral_settings')->first();
        if (!$row) {
            return;
        }

        $decoded = json_decode((string) $row->value, true);
        if (!is_array($decoded)) {
            $decoded = [];
        }

        $decoded['friend_trigger'] = 'signup';
        $decoded['referrer_trigger'] = 'signup';

        DB::table('site_settings')
            ->where('id', $row->id)
            ->update([
                'value'      => json_encode($decoded),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Keep existing configured triggers untouched on rollback
    }
};
