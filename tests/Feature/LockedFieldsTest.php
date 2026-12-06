<?php

namespace Tests\Feature;

use App\Cart\Cart;
use App\Livewire\Admin\EraseCustomer;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\ProductForm;
use App\Livewire\CancelOrder;
use App\Livewire\Checkout;
use App\Livewire\Login;
use App\Livewire\Merchant\Account;
use App\Livewire\Merchant\OrderShow as MerchantOrderShow;
use App\Livewire\Merchant\ProductShow;
use App\Livewire\Merchant\Register;
use App\Livewire\Merchant\StaffForm;
use App\Livewire\Merchant\StoreData;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\MerchantUser;
use Livewire\Exceptions\PublicPropertyNotFoundException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/**
 * A page cannot change what the server fixed for it (docs/10-testing.md, part 2): every
 * #[Locked] property of the sensitive components refuses a new value, and the store page
 * has no IBAN or CR field to send (D-116: those change by a request the admin approves).
 */
class LockedFieldsTest extends TestCase
{
    use MakesOrders;

    /** @param  array<string, mixed>  $values  property => the value a tampered page would send */
    private function assertLocked(Testable $component, array $values): void
    {
        foreach ($values as $property => $value) {
            $before = $component->get($property);
            try {
                $component->set($property, $value);
                $this->fail($property.' took a value from the page');
            } catch (CannotUpdateLockedPropertyException) {
                $this->assertSame($before, $component->get($property), $property);
            }
        }
    }

    private function admin(): void
    {
        $admin = Admin::query()->create(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    private function owner(Merchant $merchant): MerchantUser
    {
        $owner = $merchant->users()->where('is_primary', true)->sole();
        $this->actingAs($owner, 'merchant');

        return $owner;
    }

    public function test_checkout_step(): void
    {
        app(Cart::class)->set('TF-001', 1);

        // Skipping the address and the payment step to land on "confirm".
        $this->assertLocked(Livewire::test(Checkout::class), ['step' => 3, 'reached' => 3]);
    }

    public function test_admin_order_page_refund_and_move(): void
    {
        $order = $this->placeOrder(['TF-001' => 1]);
        $other = $this->placeOrder(['TF-002' => 1]);
        $this->admin();

        $this->assertLocked(Livewire::test(OrderShow::class, ['order' => $order]), [
            'refundPart' => $other->merchantOrders->sole()->id,
            'askPart' => $other->merchantOrders->sole()->id,
            'askTo' => 'delivered',
            'askSeen' => 'shipped',
        ]);
    }

    public function test_erase_customer_target(): void
    {
        $customer = Customer::query()->forceCreate(['phone' => '0551234567', 'name' => 'نورة']);
        $other = Customer::query()->forceCreate(['phone' => '0557654321', 'name' => 'ريم']);
        $this->admin();

        $this->assertLocked(Livewire::test(EraseCustomer::class, ['customer' => $customer]), ['customerId' => $other->id]);
    }

    public function test_merchant_sign_up_step_and_verified_phone(): void
    {
        // Jumping past the text code, or claiming a phone that was never verified.
        $this->assertLocked(Livewire::test(Register::class), ['step' => 'code', 'verified' => '0551234567', 'resubmit' => true]);
    }

    public function test_sign_in_code_phone(): void
    {
        // Skipping the code, or opening the merchant-or-buyer choice without one (docs/12-accounts.md, part 9).
        $this->assertLocked(Livewire::test(Login::class), ['sentTo' => '0551234567', 'sentAt' => 1, 'choosing' => 'بيت الأواني', 'choosingBy' => 'email']);
    }

    public function test_buyer_cancel_order_number(): void
    {
        $order = $this->placeOrder(['TF-001' => 1]);
        $other = $this->placeOrder(['TF-002' => 1], '0557654321', forget: true);

        $this->assertLocked(Livewire::test(CancelOrder::class, ['number' => $order->number]), ['number' => $other->number]);
    }

    public function test_merchant_pages_ids(): void
    {
        $merchant = $this->taxedMerchant();
        $part = $this->placeOrder(['TF-POT' => 1])->merchantOrders->sole();
        $product = $merchant->products()->sole();
        $staff = $merchant->users()->create(['name' => 'فهد', 'email' => 'staff@example.test', 'phone' => '0559999999', 'password' => 'secret123', 'permissions' => ['products']]);
        $staff->forceFill(['is_primary' => false])->save();
        $this->owner($merchant);

        // Another store's shipment, product or staff account, by changing the id on the page.
        $this->assertLocked(Livewire::test(MerchantOrderShow::class, ['part' => $part]), ['partId' => $part->id + 1, 'askPart' => $part->id + 1]);
        $this->assertLocked(Livewire::test(ProductShow::class, ['product' => $product]), ['productId' => $product->id + 1]);
        $this->assertLocked(Livewire::test(StaffForm::class, ['staff' => $staff]), ['staffId' => $staff->id + 1]);
        $this->assertLocked(Livewire::test(ProductForm::class, ['product' => $product, 'forMerchant' => true]), [
            'productId' => $product->id + 1, 'forMerchant' => false, 'merchantProduct' => false,
        ]);
        $this->assertLocked(Livewire::test(Account::class), ['pending' => '0551112222']);
    }

    public function test_store_page_cannot_change_iban_or_cr(): void
    {
        $merchant = $this->taxedMerchant();
        $merchant->forceFill(['cr_number' => '1010123456', 'iban' => 'SA0380000000608010167519'])->save();
        $this->owner($merchant);

        foreach (['iban' => 'SA4420000001234567891234', 'cr_number' => '1010999999', 'trade_name' => 'اسم ثاني', 'status' => 'approved'] as $field => $value) {
            try {
                Livewire::test(StoreData::class)->set($field, $value);
                $this->fail($field.' is a field on the store page');
            } catch (PublicPropertyNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }

        // Saving the page keeps them as they were.
        Livewire::test(StoreData::class)->set('city', 'جدة')->call('save')->assertHasNoErrors();
        $merchant->refresh();
        $this->assertSame(['جدة', '1010123456', 'SA0380000000608010167519', 'بيت القدور'], [$merchant->city, $merchant->cr_number, $merchant->iban, $merchant->trade_name]);
    }
}
