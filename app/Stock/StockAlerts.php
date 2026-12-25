<?php

namespace App\Stock;

use App\Enums\AdminPermission;
use App\Mail\StoreMessage;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockAlert;
use App\Notifications\Inbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * "Tell me when it is back" (docs/15-pre-launch.md, part 48, D-533). A buyer signed in with Google gets an
 * email and an in-site notification on their own. A guest leaves a mobile number: the store sees it in
 * /admin/stock-alerts and writes to them on WhatsApp.
 */
final class StockAlerts
{
    public function __construct(private readonly Inbox $inbox) {}

    /** Asking twice keeps one row. */
    public static function ask(int $variantId, ?int $customerId, ?string $phone = null): void
    {
        StockAlert::query()->insertOrIgnore([
            'product_variant_id' => $variantId,
            'customer_id' => $customerId,
            'phone' => $customerId === null ? $phone : null,
            'created_at' => now(),
        ]);
    }

    /** The variant went from none to some: tell whoever waits, from the queue, once the change is saved. */
    public static function back(int $variantId): void
    {
        if (StockAlert::query()->where('product_variant_id', $variantId)->exists()) {
            TellWaiting::dispatch($variantId)->afterCommit();
        }
    }

    /** The product shows in the store again, with its quantity as it was. */
    public static function shown(Product $product): void
    {
        $product->variants()->where('qty', '>', 0)->pluck('id')->each(fn ($id) => self::back((int) $id));
    }

    /**
     * Emails the signed-in buyers who can order now, and deletes their rows. With a variant, the store also
     * hears how many numbers wait for it. Without one it catches what was missed, like a merchant who came back.
     *
     * @return int How many buyers were emailed.
     */
    public function tell(?int $variantId = null): int
    {
        $waiting = StockAlert::query()->available()
            ->when($variantId !== null, fn ($q) => $q->where('product_variant_id', $variantId));

        $told = 0;
        $rows = (clone $waiting)->whereNotNull('customer_id')
            ->with(['customer', 'variant.product', 'variant.optionValue1', 'variant.optionValue2'])->orderBy('id')->get();
        foreach ($rows as $row) {
            try {
                $told += (int) DB::transaction(fn () => $this->email($row));
            } catch (Throwable $e) {
                Log::error('Back-in-stock email not sent: '.$e->getMessage());
            }
        }

        $phones = $variantId === null ? 0 : (clone $waiting)->whereNotNull('phone')->count();
        if ($phones > 0) {
            $variant = ProductVariant::query()->with(['product', 'optionValue1', 'optionValue2'])->findOrFail($variantId);
            $this->inbox->admins('alerts.admin.bell', ['name' => self::name($variant), 'n' => $phones],
                route('admin.stock-alerts', absolute: false), AdminPermission::Customers);
        }

        return $told;
    }

    /** "خلاط كينوود (أسود)", or the name alone for a product with no choices. */
    public static function name(ProductVariant $variant): string
    {
        $label = $variant->label();

        return $variant->product->name.($label === null ? '' : ' ('.$label.')');
    }

    /** The product page with this variant picked. */
    public static function url(ProductVariant $variant): string
    {
        return url('/products/'.$variant->product_id).($variant->label() === null ? '' : '?sku='.rawurlencode($variant->sku));
    }

    /** One buyer, in a transaction: the row goes only when the messages are written. */
    private function email(StockAlert $row): bool
    {
        if (StockAlert::query()->whereKey($row->id)->delete() === 0 || ! $row->customer?->email) {
            return false;
        }
        $name = ['name' => self::name($row->variant)];
        $url = self::url($row->variant);
        Mail::to($row->customer->email)->queue(new StoreMessage(__('alerts.mail.title', $name), [__('alerts.mail.text', $name)], $url, __('alerts.mail.button')));
        $this->inbox->customer($row->customer_id, 'alerts.mail.title', $name, substr($url, strlen(url('/'))));

        return true;
    }
}
