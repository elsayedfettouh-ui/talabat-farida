<?php

namespace Tests\Feature;

use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The buyer hears that the store will confirm the order first (docs/15-pre-launch.md, part 26; D-439, D-440). */
class ConfirmTextTest extends TestCase
{
    use MakesOrders;

    private const LINE = 'سنتواصل معك على واتساب أو بالهاتف لتأكيد الطلب، ثم نرسل إليك رسالة عند شحنه.';

    public function test_the_order_email_says_the_order_will_be_confirmed(): void
    {
        $mail = $this->fakeMail();
        $order = $this->placeOrder(['TF-001' => 1]);

        $this->assertSame(['sara@example.test', 'استلمنا طلبك رقم '.$order->number.' بمبلغ 199.00 ج.م، والدفع عند الاستلام. '.self::LINE], $mail->sent[0]);
    }

    public function test_the_done_page_says_it_too(): void
    {
        $this->fakeMail();
        $order = $this->placeOrder(['TF-001' => 1]);

        $this->get('/checkout/done')->assertOk()->assertSeeInOrder([$order->number, 'ستحتاجه مع رقم هاتفك لتتابع الطلب.', self::LINE]);
    }
}
