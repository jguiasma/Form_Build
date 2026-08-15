<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('accounts', 'failed_biometric_attempts')) {
                $table->unsignedInteger('failed_biometric_attempts')->default(0)->after('biometric_enabled');
            }

            if (!Schema::hasColumn('accounts', 'biometric_blocked_until')) {
                $table->timestamp('biometric_blocked_until')->nullable()->after('failed_biometric_attempts');
            }
        });

        if (!Schema::hasTable('biometric_attempt_logs')) {
            Schema::create('biometric_attempt_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
                $table->foreignId('form_id')->nullable()->constrained('forms')->nullOnDelete();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('status');
                $table->string('reason')->nullable();
                $table->decimal('distance', 8, 6)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('biometric_attempt_logs');

        Schema::table('accounts', function (Blueprint $table) {
            if (Schema::hasColumn('accounts', 'failed_biometric_attempts')) {
                $table->dropColumn('failed_biometric_attempts');
            }

            if (Schema::hasColumn('accounts', 'biometric_blocked_until')) {
                $table->dropColumn('biometric_blocked_until');
            }
        });
    }
};
