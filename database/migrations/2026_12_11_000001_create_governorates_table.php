<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Egypt's 27 governorates with the shipping price the super admin sets (docs/14-egypt.md, part 5, D-218).
 * They start closed: a governorate shows at checkout once it has a price and is switched on.
 */
return new class extends Migration
{
    private const NAMES = [
        'القاهرة', 'الجيزة', 'الإسكندرية', 'القليوبية', 'الشرقية', 'الدقهلية', 'الغربية', 'المنوفية', 'البحيرة',
        'كفر الشيخ', 'دمياط', 'بورسعيد', 'الإسماعيلية', 'السويس', 'الفيوم', 'بني سويف', 'المنيا', 'أسيوط',
        'سوهاج', 'قنا', 'الأقصر', 'أسوان', 'البحر الأحمر', 'الوادي الجديد', 'مطروح', 'شمال سيناء', 'جنوب سيناء',
    ];

    public function up(): void
    {
        Schema::create('governorates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->decimal('shipping_fee', 12, 3)->default(0);
            $table->string('delivery_days', 50)->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('governorates')->insert(array_map(
            fn (string $name, int $i) => ['name' => $name, 'sort_order' => $i + 1, 'created_at' => $now, 'updated_at' => $now],
            self::NAMES, array_keys(self::NAMES),
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('governorates');
    }
};
