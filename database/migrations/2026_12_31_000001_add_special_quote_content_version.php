<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Version 1 of the "special_quote" texts page, the price message (docs/15-pre-launch.md, part 58.12), on databases that had
 * their first versions before that page existed. Adds one row only when it is missing; changes nothing else.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('content_versions')->where('key', 'special_quote')->exists()) {
            return;
        }
        DB::table('content_versions')->insert([
            'key' => 'special_quote',
            'version' => 1,
            'body' => json_encode((require database_path('content/defaults.php'))['special_quote'], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);
        Cache::forget('content.special_quote');
    }

    public function down(): void
    {
        DB::table('content_versions')->where('key', 'special_quote')->where('version', 1)->whereNull('admin_id')->delete();
        Cache::forget('content.special_quote');
    }
};
