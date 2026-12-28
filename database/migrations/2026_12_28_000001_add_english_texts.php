<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The English pages (docs/15-pre-launch.md, part 54, D-539 to D-541): empty columns for the English names and
 * descriptions, filled for the products and categories in database/content/english.php by their exact Arabic
 * name, and version 1 of each English site text. No Arabic text changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('name_en', 200)->nullable()->after('name');
            $table->text('description_en')->nullable()->after('description');
            // {"اللون": "Color", "أحمر": "Red"}: by the Arabic word, as saving a product writes its options again.
            $table->json('options_en')->nullable()->after('has_variants');
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->string('name_en', 100)->nullable()->after('name');
        });

        $english = require database_path('content/english.php');
        foreach ($english['categories'] as $name => $text) {
            DB::table('categories')->where('name', $name)->update(['name_en' => $text]);
        }
        foreach ($english['products'] as $name => $text) {
            DB::table('products')->where('name', $name)->update([
                'name_en' => $text['name'],
                'description_en' => $text['description'],
                'options_en' => isset($text['options']) ? json_encode($text['options'], JSON_UNESCAPED_UNICODE) : null,
            ]);
        }

        foreach (require database_path('content/defaults.php') as $key => $body) {
            if (str_ends_with($key, '_en') && ! DB::table('content_versions')->where('key', $key)->exists()) {
                DB::table('content_versions')->insert(['key' => $key, 'version' => 1, 'body' => json_encode($body, JSON_UNESCAPED_UNICODE), 'created_at' => now()]);
                Cache::forget('content.'.$key);
            }
        }
    }

    public function down(): void
    {
        $keys = array_filter(array_keys(require database_path('content/defaults.php')), fn (string $key) => str_ends_with($key, '_en'));
        DB::table('content_versions')->whereIn('key', $keys)->delete();
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['name_en', 'description_en', 'options_en']));
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('name_en'));
    }
};
