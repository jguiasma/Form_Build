<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('profiles')) {
            Schema::create('profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('account_id')->unique()->constrained('accounts')->onDelete('cascade');
                $table->string('specialty')->nullable();
                $table->string('avatar')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasColumn('accounts', 'specialty') || Schema::hasColumn('accounts', 'avatar')) {
            DB::table('accounts')
                ->orderBy('id')
                ->chunk(100, function ($accounts) {
                    foreach ($accounts as $account) {
                        $specialty = property_exists($account, 'specialty') ? $account->specialty : null;
                        $avatar = property_exists($account, 'avatar') ? $account->avatar : null;

                        if (!$specialty && !$avatar) {
                            continue;
                        }

                        DB::table('profiles')->updateOrInsert(
                            ['account_id' => $account->id],
                            [
                                'specialty' => $specialty,
                                'avatar' => $avatar,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                });
        }

        Schema::table('accounts', function (Blueprint $table) {
            if (Schema::hasColumn('accounts', 'specialty')) {
                $table->dropColumn('specialty');
            }

            if (Schema::hasColumn('accounts', 'avatar')) {
                $table->dropColumn('avatar');
            }
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('accounts', 'specialty')) {
                $table->string('specialty')->nullable()->after('phone_number');
            }

            if (!Schema::hasColumn('accounts', 'avatar')) {
                $table->string('avatar')->nullable()->after('specialty');
            }
        });

        if (Schema::hasTable('profiles')) {
            DB::table('profiles')
                ->orderBy('id')
                ->chunk(100, function ($profiles) {
                    foreach ($profiles as $profile) {
                        DB::table('accounts')
                            ->where('id', $profile->account_id)
                            ->update([
                                'specialty' => $profile->specialty,
                                'avatar' => $profile->avatar,
                            ]);
                    }
                });

            Schema::dropIfExists('profiles');
        }
    }
};
