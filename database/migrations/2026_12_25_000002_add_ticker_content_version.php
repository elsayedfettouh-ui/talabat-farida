<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Version 1 of the "ticker" texts page, with no text (docs/15-pre-launch.md, part 47), on databases that had
 * their first versions before that page existed. Adds one row only when it is missing; changes nothing else.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('content_versions')->where('key', 'ticker')->exists()) {
            return;
        }
        DB::table('content_versions')->insert([
            'key' => 'ticker',
            'version' => 1,
            'body' => json_encode((require database_path('content/defaults.php'))['ticker'], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);
        Cache::forget('content.ticker');
    }

    public function down(): void
    {
        DB::table('content_versions')->where('key', 'ticker')->where('version', 1)->whereNull('admin_id')->delete();
        Cache::forget('content.ticker');
    }
};
