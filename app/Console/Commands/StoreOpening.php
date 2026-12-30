<?php

namespace App\Console\Commands;

use App\Enums\MerchantOrderStatus;
use App\Enums\SpecialRequestStatus;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductRating;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\Setting;
use App\Models\SpecialRequest;
use App\Models\StockMovement;
use App\Notifications\Inbox;
use App\Stock\StockAlerts;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Run once before the store opens (docs/16-reports.md, part 7; D-559): deletes the trial orders and special
 * requests with everything tied to them, starts every item card again with one opening line, and starts the
 * order numbers again from 1001.
 *
 * Without --run it does the whole job and then takes it back, so the trial meets the same rules as the real run.
 * It stops, changing nothing, when the last number given out is not --last (someone ordered since) or when an
 * order is not cancelled. The messages are in English: a Windows terminal shows Arabic backwards.
 */
class StoreOpening extends Command
{
    protected $signature = 'store:opening
        {--last= : The last order number given out; any other number stops the command}
        {--set=* : SKU=quantity, for each variant whose quantity changes}
        {--any : Orders that are not cancelled too; refused on production}
        {--run : Save the changes; without it nothing is kept}';

    protected $description = 'Once, before opening: delete the trial orders and start the stock from opening balances';

    /** The number before the first order (D-127). */
    private const START = 1000;

    /** In-site notifications that open what is deleted, or its number. */
    private const LINKS = '#^/(admin/(orders|requests|returns|ratings)|merchant/orders|account/orders|track)(/|\?|$)#';

    /** The second pass repeats the first, so it prints nothing. */
    private bool $quiet = false;

    public function handle(): int
    {
        $this->quiet = false;
        if ($this->option('any') && app()->isProduction()) {
            $this->error('STOPPED: --any is not allowed on production.');

            return self::FAILURE;
        }

        try {
            $this->pass(false);
            if (! $this->option('run')) {
                $this->info('=== TRIAL OK, NOTHING CHANGED ===');

                return self::SUCCESS;
            }
            // Asked between the two passes, so no buyer waits on a lock while the question is on the screen.
            if (! $this->confirm('Delete these orders and save these balances? This cannot be undone')) {
                throw new RuntimeException('not confirmed.');
            }
            $this->quiet = true;
            $photos = $this->pass(true);
        } catch (RuntimeException $e) {
            $this->error('STOPPED, nothing changed: '.$e->getMessage());

            return self::FAILURE;
        }
        Storage::disk('local')->delete($photos);
        $this->info('=== OPENING DONE ===');

        return self::SUCCESS;
    }

    /**
     * The whole job in one transaction, kept or taken back.
     *
     * @return list<string> Photos of the deleted requests, to delete once saved.
     */
    private function pass(bool $keep): array
    {
        DB::beginTransaction();
        try {
            $photos = $this->work();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        $keep ? DB::commit() : DB::rollBack();

        return $photos;
    }

    /** @return list<string> */
    private function work(): array
    {
        // First, the row every new order and request locks for its number: none can come in until this ends.
        $counter = Setting::query()->whereKey('order_number')->lockForUpdate()->first();
        $last = (int) ($counter->value ?? self::START);
        if ((string) $this->option('last') !== (string) $last) {
            throw new RuntimeException("the last number given out is {$last}, not --last={$this->option('last')}.");
        }
        $sets = $this->sets();
        if (! $this->option('any')) {
            $this->onlyCancelled();
        }

        $photos = SpecialRequest::query()->whereNotNull('photo')->pluck('photo')->all();
        $this->delete();
        $counter?->forceFill(['value' => (string) self::START])->save();
        $this->open($sets);
        $this->check();

        return $photos;
    }

    /** @return array<string, int> SKU => quantity */
    private function sets(): array
    {
        $sets = [];
        foreach ($this->option('set') as $set) {
            if (! preg_match('/^(.+)=(\d{1,7})$/', $set, $m) || isset($sets[$m[1]])) {
                throw new RuntimeException("--set={$set} is not SKU=quantity, or its SKU is there twice.");
            }
            if (! ProductVariant::query()->where('sku', $m[1])->exists()) {
                throw new RuntimeException("no variant has the SKU {$m[1]}.");
            }
            $sets[$m[1]] = (int) $m[2];
        }

        return $sets;
    }

    private function onlyCancelled(): void
    {
        $live = [
            ...Order::query()->whereHas('merchantOrders', fn ($q) => $q->where('status', '!=', MerchantOrderStatus::Cancelled->value))->pluck('number'),
            ...SpecialRequest::query()->where('status', '!=', SpecialRequestStatus::Cancelled->value)->pluck('number'),
        ];
        if ($live !== []) {
            throw new RuntimeException('not cancelled: '.implode(', ', array_unique($live)).'.');
        }
    }

    /**
     * Children first: the tables refuse to lose a row another one points at. The numbers start again but the ids
     * do not, so a browser that opened a trial order cannot open the new one with its number.
     */
    private function delete(): void
    {
        $orders = Order::query()->orderBy('number')->pluck('number')->implode(', ') ?: 'none';
        $requests = SpecialRequest::query()->orderBy('number')->pluck('number')->implode(', ') ?: 'none';

        $links = DatabaseNotification::query()->where('type', Inbox::TYPE)->get(['id', 'data'])
            ->filter(fn (DatabaseNotification $n) => preg_match(self::LINKS, (string) ($n->data['url'] ?? '')) === 1)->pluck('id');
        $rows = ['notifications' => 0];
        foreach ($links->chunk(500) as $ids) {
            $rows['notifications'] += DatabaseNotification::query()->whereKey($ids->all())->delete();
        }
        foreach ([ProductRating::class, ReturnRequest::class, StockMovement::class, SpecialRequest::class, OrderItem::class, MerchantOrder::class, Order::class] as $model) {
            $rows[(new $model)->getTable()] = $model::query()->toBase()->delete();
        }
        if (! $this->quiet) {
            $this->line("Orders:   {$orders}");
            $this->line("Requests: {$requests}");
            $this->table(['Deleted from', 'Rows'], array_map(fn ($t, $n) => [$t, $n], array_keys($rows), $rows));
        }
    }

    /**
     * One opening line per variant, deleted ones too (D-283): its quantity now, or the one given.
     *
     * @param  array<string, int>  $sets
     */
    private function open(array $sets): void
    {
        $rows = [];
        $total = [0, 0];
        foreach (ProductVariant::withTrashed()->orderBy('id')->lockForUpdate()->get() as $variant) {
            $old = (int) $variant->qty;
            $new = $variant->trashed() ? $old : ($sets[$variant->sku] ?? $old);
            if ($new !== $old) {
                $variant->forceFill(['qty' => $new])->save();
                if ($old < 1) {
                    StockAlerts::back($variant->id);
                }
            }
            StockMovement::query()->create(['product_variant_id' => $variant->id, 'type' => StockMovement::OPENING, 'qty' => $new, 'balance' => $new]);
            $total = [$total[0] + $old, $total[1] + $new];
            $rows[] = [$variant->sku.($variant->trashed() ? ' (deleted)' : ''), $old, $new, $new === $old ? '' : '<-- changed'];
        }
        if (! $this->quiet) {
            $this->table(['SKU', 'Was', 'Opening', ''], [...$rows, ['TOTAL', ...$total, '']]);
        }
    }

    private function check(): void
    {
        $left = Order::query()->count() + SpecialRequest::query()->count();
        $lines = StockMovement::query()->count();
        $wrong = ProductVariant::withTrashed()->withSum('movements as moved', 'qty')->get()->filter(fn ($v) => (int) $v->getAttribute('moved') !== (int) $v->qty)->count();
        if ($left !== 0 || $lines !== ProductVariant::withTrashed()->count() || $wrong !== 0) {
            throw new RuntimeException('the numbers do not match after the change.');
        }
    }
}
