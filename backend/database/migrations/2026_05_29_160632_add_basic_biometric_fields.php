<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('accounts', 'biometric_template')) {
                $table->longText('biometric_template')->nullable()->after('role_id');
            }

            if (!Schema::hasColumn('accounts', 'biometric_enabled')) {
                $table->boolean('biometric_enabled')->default(false)->after('biometric_template');
            }
        });

        Schema::table('form_responses', function (Blueprint $table) {
            if (!Schema::hasColumn('form_responses', 'biometric_verified_at')) {
                $table->timestamp('biometric_verified_at')->nullable()->after('submitted_at');
            }

            if (!Schema::hasColumn('form_responses', 'biometric_match_distance')) {
                $table->decimal('biometric_match_distance', 8, 6)->nullable()->after('biometric_verified_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            if (Schema::hasColumn('accounts', 'biometric_template')) {
                $table->dropColumn('biometric_template');
            }

            if (Schema::hasColumn('accounts', 'biometric_enabled')) {
                $table->dropColumn('biometric_enabled');
            }
        });

        Schema::table('form_responses', function (Blueprint $table) {
            if (Schema::hasColumn('form_responses', 'biometric_verified_at')) {
                $table->dropColumn('biometric_verified_at');
            }

            if (Schema::hasColumn('form_responses', 'biometric_match_distance')) {
                $table->dropColumn('biometric_match_distance');
            }
        });
    }
};
