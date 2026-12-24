<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'active_phone')) {
                $table->string('active_phone', 20)->nullable()->unique()->after('phone');
            }
            if (!Schema::hasColumn('users', 'registration_step')) {
                $table->unsignedTinyInteger('registration_step')->default(0)->after('status');
            }
            if (!Schema::hasColumn('users', 'registration_completed_at')) {
                $table->dateTime('registration_completed_at')->nullable()->after('registration_step');
            }
            if (!Schema::hasColumn('users', 'deactivated_at')) {
                $table->dateTime('deactivated_at')->nullable()->after('registration_completed_at');
            }
            if (!Schema::hasColumn('users', 'deactivation_reason')) {
                $table->string('deactivation_reason', 500)->nullable()->after('deactivated_at');
            }
            if (!Schema::hasColumn('users', 'deletion_requested_at')) {
                $table->dateTime('deletion_requested_at')->nullable()->after('deactivation_reason');
            }
            if (!Schema::hasColumn('users', 'deletion_reason')) {
                $table->string('deletion_reason', 500)->nullable()->after('deletion_requested_at');
            }
            if (!Schema::hasColumn('users', 'deleted_phone_hash')) {
                $table->char('deleted_phone_hash', 64)->nullable()->index()->after('deletion_reason');
            }
            if (!Schema::hasColumn('users', 'suspended_at')) {
                $table->dateTime('suspended_at')->nullable()->after('deleted_phone_hash');
            }
            if (!Schema::hasColumn('users', 'suspension_reason')) {
                $table->string('suspension_reason', 500)->nullable()->after('suspended_at');
            }
            if (!Schema::hasColumn('users', 'banned_at')) {
                $table->dateTime('banned_at')->nullable()->after('suspension_reason');
            }
            if (!Schema::hasColumn('users', 'ban_reason')) {
                $table->string('ban_reason', 500)->nullable()->after('banned_at');
            }
        });

        // Safe production backfill of active_phone & registration_completed_at for existing live users
        $seenPhones = [];
        DB::table('users')
            ->whereNull('deleted_at')
            ->where('status', '!=', 'deleted')
            ->whereNotNull('phone')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use (&$seenPhones) {
                foreach ($rows as $row) {
                    $raw = (string) $row->phone;
                    if (str_starts_with($raw, 'deleted_')) {
                        continue;
                    }
                    $clean = preg_replace('/[^0-9]/', '', $raw);
                    if (strlen($clean) === 12 && str_starts_with($clean, '91')) {
                        $clean = substr($clean, 2);
                    } elseif (strlen($clean) === 11 && str_starts_with($clean, '0')) {
                        $clean = substr($clean, 1);
                    }
                    if (strlen($clean) === 10 && !isset($seenPhones[$clean])) {
                        $seenPhones[$clean] = true;
                        DB::table('users')->where('id', $row->id)->update([
                            'active_phone'              => $clean,
                            'registration_completed_at' => $row->registration_completed_at ?? $row->created_at ?? now(),
                        ]);
                    }
                }
            });

        if (Schema::hasTable('otp_challenges') && !Schema::hasColumn('otp_challenges', 'proof_purpose')) {
            Schema::table('otp_challenges', function (Blueprint $table) {
                $table->string('proof_purpose', 40)->nullable()->after('purpose');
            });
        }

        if (!Schema::hasTable('restricted_identifiers')) {
            Schema::create('restricted_identifiers', function (Blueprint $table) {
                $table->id();
                $table->char('identifier_hash', 64)->index();
                $table->string('identifier_type', 32)->default('phone');
                $table->string('restriction_type', 32)->default('banned')->index();
                $table->string('reason', 500)->nullable();
                $table->unsignedBigInteger('source_user_id')->nullable()->index();
                $table->unsignedBigInteger('restricted_by')->nullable();
                $table->dateTime('restricted_at');
                $table->dateTime('lifted_at')->nullable()->index();
                $table->unsignedBigInteger('lifted_by')->nullable();
                $table->string('review_notes', 500)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('account_deletion_logs')) {
            Schema::create('account_deletion_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('reason_code', 64)->nullable()->index();
                $table->string('reason_text', 500)->nullable();
                $table->string('status', 32)->default('completed')->index();
                $table->boolean('had_active_subscription')->default(false);
                $table->dateTime('requested_at');
                $table->dateTime('completed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_deletion_logs');
        Schema::dropIfExists('restricted_identifiers');

        if (Schema::hasTable('otp_challenges') && Schema::hasColumn('otp_challenges', 'proof_purpose')) {
            Schema::table('otp_challenges', function (Blueprint $table) {
                $table->dropColumn('proof_purpose');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter([
                'active_phone',
                'registration_step',
                'registration_completed_at',
                'deactivated_at',
                'deactivation_reason',
                'deletion_requested_at',
                'deletion_reason',
                'deleted_phone_hash',
                'suspended_at',
                'suspension_reason',
                'banned_at',
                'ban_reason',
            ], fn (string $c) => Schema::hasColumn('users', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
