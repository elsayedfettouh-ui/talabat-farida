<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Staff accounts for the super admin panel (docs/08-admin.md, part 6.1, D-509).
 * Every account that exists now is a super admin, so it stays one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->boolean('is_primary')->default(false)->after('password');
            $table->json('permissions')->nullable()->after('is_primary');
            $table->boolean('must_change_password')->default(false)->after('permissions');
            $table->timestamp('suspended_at')->nullable()->after('must_change_password');
            $table->softDeletes();
        });

        DB::table('admins')->update(['is_primary' => true]);
    }

    /**
     * Without these columns the code before D-509 treats every row as a super admin, so staff
     * accounts are locked first: a password nobody knows and no open "remember" token.
     */
    public function down(): void
    {
        DB::table('admins')->where('is_primary', false)->orderBy('id')->pluck('id')->each(
            fn (int $id) => DB::table('admins')->where('id', $id)->update(['password' => Hash::make(Str::random(60)), 'remember_token' => null])
        );

        Schema::table('admins', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['is_primary', 'permissions', 'must_change_password', 'suspended_at']);
        });
    }
};
