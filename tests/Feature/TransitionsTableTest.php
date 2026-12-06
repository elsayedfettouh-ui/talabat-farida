<?php

namespace Tests\Feature;

use App\Admin\StaleState;
use App\Enums\MerchantOrderStatus as S;
use App\Models\Admin;
use App\Models\ProductVariant;
use App\Orders\Transitions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/**
 * Every (from, to, who) of 5 statuses × 5 statuses × 4 actors (docs/10-testing.md, part 2).
 * The moves in docs/06-orders.md, part 3, and the system cancel in docs/07-payments-shipping.md,
 * part 5, go through; anything else is refused and nothing changes.
 */
class TransitionsTableTest extends TestCase
{
    use MakesOrders;

    /** The tables in the docs, written out here so the code is checked against them, not against itself. */
    private const ALLOWED = [
        'new>shipped>merchant', 'new>shipped>admin',
        'shipped>delivered>merchant', 'shipped>delivered>admin',
        'new>cancelled>customer', 'new>cancelled>merchant', 'new>cancelled>admin', 'shipped>cancelled>admin',
        'delivered>returned>admin',
        'shipped>new>admin', 'delivered>shipped>admin',
        'new>cancelled>system',
    ];

    private const ACTORS = [Transitions::CUSTOMER, Transitions::MERCHANT, Transitions::ADMIN, Transitions::SYSTEM];

    /** @return iterable<string, array{S, S, string, bool}> */
    public static function moves(): iterable
    {
        foreach (S::cases() as $from) {
            foreach (S::cases() as $to) {
                foreach (self::ACTORS as $who) {
                    $key = $from->value.'>'.$to->value.'>'.$who;
                    yield $key => [$from, $to, $who, in_array($key, self::ALLOWED, true)];
                }
            }
        }
    }

    public function test_the_code_table_matches_the_docs(): void
    {
        $table = array_map(fn ($row) => $row[0]->value.'>'.$row[1]->value.'>'.$row[2], Transitions::TABLE);
        sort($table);
        $docs = self::ALLOWED;
        sort($docs);

        $this->assertSame($docs, $table);
    }

    #[DataProvider('moves')]
    public function test_move(S $from, S $to, string $who, bool $allowed): void
    {
        $this->fakeSms();
        $part = $this->placeOrder(['TF-001' => 2])->merchantOrders->sole();
        // Put the part where the move starts; a delivered one is inside the return window.
        $part->forceFill([
            'status' => $from,
            'shipped_at' => in_array($from, [S::Shipped, S::Delivered], true) ? now()->subDay() : null,
            'delivered_at' => in_array($from, [S::Delivered, S::Returned], true) ? now()->subHour() : null,
        ])->save();
        if ($who === Transitions::ADMIN) {
            $admin = Admin::query()->create(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
            $this->actingAs($admin, 'admin');
        }
        $before = $part->fresh()->getAttributes();
        $stock = ProductVariant::query()->where('sku', 'TF-001')->value('qty');

        try {
            app(Transitions::class)->move($part->fresh(), $from, $to, $who, 'سبب التجربة');
        } catch (StaleState $e) {
            $this->assertFalse($allowed, "Refused an allowed move: {$e->getMessage()}");
            $this->assertSame(__('orders.not_allowed'), $e->getMessage());
            $this->assertSame($before, $part->fresh()->getAttributes());
            $this->assertSame($stock, ProductVariant::query()->where('sku', 'TF-001')->value('qty'));

            return;
        }

        $this->assertTrue($allowed, 'Made a move missing from the table');
        $this->assertSame($to, $part->fresh()->status);
        // A cancel gives the stock back; nothing else touches it (D-125).
        $this->assertSame($to === S::Cancelled ? $stock + 2 : $stock, ProductVariant::query()->where('sku', 'TF-001')->value('qty'));
    }
}
