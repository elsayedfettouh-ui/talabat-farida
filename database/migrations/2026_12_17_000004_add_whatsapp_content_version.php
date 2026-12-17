<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Version 1 of the "whatsapp" texts page (docs/15-pre-launch.md, part 28) on databases that had their first
 * versions before that page existed. Adds one row only when it is missing; changes nothing else.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('content_versions')->where('key', 'whatsapp')->exists()) {
            return;
        }
        DB::table('content_versions')->insert([
            'key' => 'whatsapp',
            'version' => 1,
            'body' => json_encode((require database_path('content/defaults.php'))['whatsapp'], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);
        Cache::forget('content.whatsapp');
    }

    public function down(): void
    {
        DB::table('content_versions')->where('key', 'whatsapp')->where('version', 1)->whereNull('admin_id')->delete();
        Cache::forget('content.whatsapp');
    }
};
