<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The product's brand for search engines (docs/15-pre-launch.md, part 45, D-525). An empty column, then
 * the owner's products on file get theirs once, read from their names.
 */
return new class extends Migration
{
    /** The brand as the store writes it in names => the brand itself. */
    private const NAMES = [
        'فيليبس' => 'Philips',
        'نيوتريكوك' => 'Nutricook',
        'نوتري بوليت' => 'Nutribullet',
        'كينوود' => 'Kenwood',
        'براون' => 'Braun',
        'راسل هوبز' => 'Russell Hobbs',
    ];

    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('brand', 70)->nullable()->after('has_variants');
        });

        $this->fillFromNames();
    }

    /** Only the owner's products without a brand; a name with none of the brands stays empty. */
    public function fillFromNames(): void
    {
        $owners = DB::table('merchants')->where('is_owner', true)->pluck('id');
        foreach (self::NAMES as $name => $brand) {
            DB::table('products')->whereIn('merchant_id', $owners)->whereNull('brand')->where('name', 'like', '%'.$name.'%')->update(['brand' => $brand]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('brand');
        });
    }
};
