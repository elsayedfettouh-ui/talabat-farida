<?php

namespace Tests\Feature;

use App\Livewire\Admin\PayoutShow;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Merchant;
use App\Models\MerchantPayout;
use App\Models\MerchantUser;
use App\Notifications\Inbox;
use App\Payments\Payouts;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** An adjustment on a merchant's statement: a debit or a credit with its reason, no money moved (docs/15-pre-launch.md, part 42). */
class PayoutAdjustmentTest extends TestCase
{
    use MakesOrders;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = Admin::query()->create(['email' => 'boss@example.test', 'name' => 'المدير', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    public function test_a_debit_and_a_credit_adjustment_enter_the_ledger_with_their_reason(): void
    {
        $merchant = $this->taxedMerchant();
        $today = now()->display()->format('Y-m-d');

        $this->adjust($merchant, MerchantPayout::ADJUST_DEBIT, '50', 'غرامة تأخير شحن طلب 1012')->assertHasNoErrors();
        $this->adjust($merchant, MerchantPayout::ADJUST_CREDIT, '20.25', 'تعويض عن عمولة زائدة')->assertHasNoErrors();

        $s = Payouts::statement($merchant->fresh());
        $this->assertSame([
            [$today, MerchantPayout::ADJUST_DEBIT, '50.000', null, '-50.000'],
            [$today, MerchantPayout::ADJUST_CREDIT, null, '20.250', '-29.750'],
        ], array_map(fn ($r) => [$r['date'], $r['kind'], $r['debit'], $r['credit'], $r['balance']], $s['rows']));
        $this->assertSame('-29.750', $s['balance']);
        $this->assertSame('تسوية بالخصم من التاجر: غرامة تأخير شحن طلب 1012', Payouts::details($s['rows'][0], false));
        $this->assertSame('تسوية بالإضافة لك: تعويض عن عمولة زائدة', Payouts::details($s['rows'][1], true));

        // The log keeps the reason, and the merchant's accounts with the payouts page are told.
        $log = AdminLog::query()->where('action', 'payout.created')->oldest('id')->firstOrFail();
        $this->assertSame([null, 'غرامة تأخير شحن طلب 1012'], $log->changes['السبب']);
        $owner = $this->primary($merchant);
        $this->assertSame('سُجّلت تسوية بالإضافة لك بمبلغ 20.25 ج.م', Inbox::text(Inbox::of($owner)->first()));

        $this->actingAs($owner, 'merchant');
        $this->get(route('merchant.payouts'))->assertOk()
            ->assertSee('تسوية بالخصم منك: غرامة تأخير شحن طلب 1012')->assertSee('تسوية بالإضافة لك: تعويض عن عمولة زائدة');
    }

    public function test_an_adjustment_needs_a_reason_and_a_transfer_does_not(): void
    {
        $merchant = $this->taxedMerchant();

        $this->adjust($merchant, MerchantPayout::ADJUST_DEBIT, '50', '  ')->assertHasErrors(['note' => 'required'])->assertSee('السبب');
        $this->assertSame(0, MerchantPayout::query()->count());

        $this->adjust($merchant, MerchantPayout::TO_MERCHANT, '50', '')->assertHasNoErrors();
        $this->assertSame('-50.000', Payouts::statement($merchant->fresh())['balance']);
    }

    public function test_an_unknown_direction_is_refused(): void
    {
        $this->adjust($this->taxedMerchant(), 'gift', '50', 'سبب')->assertHasErrors(['direction' => 'in']);
        $this->assertSame(0, MerchantPayout::query()->count());
    }

    private function adjust(Merchant $merchant, string $direction, string $amount, string $reason)
    {
        return Livewire::test(PayoutShow::class, ['merchant' => $merchant->fresh()])
            ->call('add')->set('direction', $direction)->set('amount', $amount)
            ->set('paid_on', now()->display()->format('Y-m-d'))->set('note', $reason)->call('save');
    }

    private function primary(Merchant $merchant): MerchantUser
    {
        return $merchant->users()->where('is_primary', true)->sole();
    }
}
