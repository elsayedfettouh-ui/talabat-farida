<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Buyers sign in with Google (docs/14-egypt.md, part 2, D-223): the phone is no longer who they are. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['phone']);
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->change();
            $table->string('google_id', 64)->nullable()->unique()->after('id');
            $table->string('email', 191)->nullable()->index()->after('google_id');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropIndex(['email']);
            $table->dropColumn(['google_id', 'email']);
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->string('phone', 20)->nullable(false)->change();
            $table->unique('phone');
        });
    }
};
