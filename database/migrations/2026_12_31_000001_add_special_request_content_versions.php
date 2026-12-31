<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Version 1 of the special requests' texts, the price message and the cancel terms (docs/15-pre-launch.md, parts 58.12
 * and 58.13), on databases that had their first versions before those pages existed. Adds a row only when it is missing;
 * changes nothing else.
 */
return new class extends Migration
{
    private const KEYS = ['special_quote', 'special_cancel', 'special_cancel_en'];

    public function up(): void
    {
        $defaults = require database_path('content/defaults.php');
        foreach (self::KEYS as $key) {
            if (! DB::table('content_versions')->where('key', $key)->exists()) {
                DB::table('content_versions')->insert([
                    'key' => $key,
                    'version' => 1,
                    'body' => json_encode($defaults[$key], JSON_UNESCAPED_UNICODE),
                    'created_at' => now(),
                ]);
            }
            Cache::forget('content.'.$key);
        }
    }

    public function down(): void
    {
        foreach (self::KEYS as $key) {
            DB::table('content_versions')->where('key', $key)->where('version', 1)->whereNull('admin_id')->delete();
            Cache::forget('content.'.$key);
        }
    }
};
