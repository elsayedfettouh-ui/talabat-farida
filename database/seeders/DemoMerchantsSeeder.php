<?php

namespace Database\Seeders;

use App\Admin\ProductData;
use App\Enums\CommissionType;
use App\Enums\DocumentType;
use App\Enums\MerchantPermission;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\MerchantChangeRequest;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo merchants to try both panels on local (docs/08-admin.md, part 8; docs/13-merchant.md, part 8):
 * one waiting with PDF files, and one approved with a new product, a waiting edit, a rejected
 * product, a staff member and a waiting data change request.
 * Their passwords are random; sign in by phone code if needed. Tests build their own data.
 */
class DemoMerchantsSeeder extends Seeder
{
    public function run(): void
    {
        $waiting = $this->merchant('بيت الأواني', 'نورة', '01011110001', 'waiting@example.test', MerchantStatus::Pending);
        foreach ([DocumentType::CommercialRegister, DocumentType::Identity, DocumentType::Iban] as $type) {
            $path = 'merchant-documents/'.$waiting->id.'/'.$type->value.'-demo.pdf';
            Storage::disk('local')->put($path, $this->pdf());
            $waiting->documents()->create(['type' => $type, 'path' => $path, 'original_name' => $type->value.'.pdf', 'size' => strlen($this->pdf())]);
        }

        $approved = $this->merchant('عالم المطبخ', 'خالد', '01011110002', 'kitchen@example.test', MerchantStatus::Approved);
        $category = Category::query()->orderBy('sort_order')->firstOrFail();

        // A new product waiting for review.
        $this->product($approved, $category, 'طقم سكاكين 6 قطع', 'utensils', '120.000', 15, ProductStatus::Pending);

        // An approved product with a waiting edit: price 89.00 to 79.00 and quantity 10 to 25.
        $kettle = $this->product($approved, $category, 'غلاية ستانلس 1.7 لتر', 'kettle', '89.000', 10, ProductStatus::Approved);
        $kettle->forceFill(['commission_type' => CommissionType::Percent, 'commission_value' => '10.000'])->save();
        $data = ProductData::from($kettle);
        $data['variants'][0]['price'] = '79.000';
        $data['variants'][0]['qty'] = 25;
        $kettle->revisions()->create(['data' => $data])->forceFill(['merchant_user_id' => $approved->users()->value('id')])->save();

        // Section 13 (docs/13-merchant.md, part 8): a rejected product with its reason,
        $pan = $this->product($approved, $category, 'مقلاة جرانيت 28 سم', 'pan', '65.000', 8, ProductStatus::Rejected);
        $pan->forceFill(['rejection_reason' => 'الصور غير واضحة، ارفع صور أوضح للمنتج.'])->save();

        // a staff member who may manage products (first sign-in by phone code, then a new password),
        $staff = $approved->users()->create([
            'name' => 'محمود', 'email' => 'staff@example.test', 'phone' => '01011110003', 'password' => Str::random(40), 'permissions' => [MerchantPermission::Products->value],
        ]);
        $staff->forceFill(['is_primary' => false, 'must_change_password' => true])->save();

        // and a waiting request to change the IBAN, with its new file.
        $path = 'merchant-documents/'.$approved->id.'/iban-change-demo.pdf';
        Storage::disk('local')->put($path, $this->pdf());
        $change = new MerchantChangeRequest([
            'data' => ['iban' => 'EG800002000156789012345180002'],
            'documents' => [['type' => DocumentType::Iban->value, 'path' => $path, 'original_name' => 'iban-new.pdf', 'size' => strlen($this->pdf())]],
        ]);
        $change->merchant()->associate($approved);
        $change->merchant_user_id = $approved->users()->where('is_primary', true)->value('id');
        $change->save();
    }

    private function merchant(string $name, string $contact, string $phone, string $email, MerchantStatus $status): Merchant
    {
        $merchant = new Merchant([
            'trade_name' => $name, 'contact_name' => $contact, 'phone' => $phone, 'email' => $email,
            'cr_number' => '10100'.substr($phone, -5), 'iban' => 'EG380019000500000000263180002', 'city' => 'القاهرة',
        ]);
        $merchant->forceFill(['status' => $status, 'approved_at' => $status === MerchantStatus::Approved ? now() : null])->save();
        $merchant->users()->create(['name' => $contact, 'email' => $email, 'phone' => $phone, 'password' => Str::random(40)])
            ->forceFill(['is_primary' => true])->save();

        return $merchant;
    }

    private function product(Merchant $merchant, Category $category, string $name, string $art, string $price, int $qty, ProductStatus $status): Product
    {
        $product = new Product(['category_id' => $category->id, 'name' => $name, 'description' => 'منتج تجريبي لتجربة لوحة الإدارة.']);
        $product->merchant()->associate($merchant);
        $product->forceFill(['status' => $status, 'approved_at' => $status === ProductStatus::Approved ? now() : null])->save();
        $product->variants()->create(['sku' => ProductData::nextSku(), 'price' => $price, 'qty' => $qty]);
        $product->images()->create(['path' => 'demo/art/'.$art.'.svg', 'position' => 0]);

        return $product;
    }

    private function pdf(): string
    {
        return "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
    }
}
