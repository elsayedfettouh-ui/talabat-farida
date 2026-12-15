<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The store's phone and WhatsApp move from the code to the settings (docs/15-pre-launch.md, part 13.6, D-337). */
return new class extends Migration
{
    private const PHONE = '01011895398';

    public function up(): void
    {
        foreach (['contact_phone', 'contact_whatsapp'] as $key) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'value' => self::PHONE, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', ['contact_phone', 'contact_whatsapp'])->delete();
    }
};
