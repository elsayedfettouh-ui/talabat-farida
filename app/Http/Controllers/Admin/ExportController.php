<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Livewire\Admin\LowStock;
use App\Livewire\Admin\StockCard;
use App\Models\Merchant;
use App\Models\ProductVariant;
use App\Orders\SalesReport;
use App\Reports\Tables;
use App\Reports\Workbook;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The Excel downloads of the admin's reports, statements and item cards (D-285, docs/16-reports.md, part 3). */
class ExportController extends Controller
{
    public function sales(Request $request): StreamedResponse
    {
        [$from, $to] = self::range($request);
        $view = in_array($request->query('view'), Tables::VIEWS, true) ? $request->query('view') : 'merchants';
        $by = $request->query('by') === 'month' ? 'month' : 'day';
        $merchant = $view !== 'merchants' && ctype_digit((string) $request->query('merchant')) ? (int) $request->query('merchant') : null;

        return Workbook::download(Tables::sales($view, $by, $from, $to, $merchant, false), self::name('sales-'.$view, $from, $to));
    }

    public function statement(Request $request, Merchant $merchant): StreamedResponse
    {
        abort_if($merchant->is_owner, 404);
        [$from, $to] = self::range($request);

        return Workbook::download(Tables::statement($merchant, $from, $to, false), self::name('statement-'.$merchant->id, $from, $to));
    }

    public function lowStock(Request $request): StreamedResponse
    {
        $merchant = ctype_digit((string) $request->query('merchant')) ? (int) $request->query('merchant') : null;

        return Workbook::download(Tables::lowStock(LowStock::scope($merchant), false), 'talabat-low-stock-'.now()->display()->format('Y-m-d'));
    }

    public function stock(Request $request, int $variant): StreamedResponse
    {
        $variant = ProductVariant::withTrashed()->with('product.merchant')->findOrFail($variant);
        StockCard::allow($variant);
        [$from, $to] = self::range($request);

        return Workbook::download(Tables::stockCard($variant, $from, $to, false), self::name('stock-'.$variant->sku, $from, $to));
    }

    /** The "from / to" days of the address, or the current month when they are wrong. @return array{Carbon, Carbon} */
    public static function range(Request $request): array
    {
        [$from, $to] = [SalesReport::day((string) $request->query('from')), SalesReport::day((string) $request->query('to'))];
        if (! $from || ! $to || $from->greaterThan($to)) {
            [$first, $today] = SalesReport::defaultRange();
            [$from, $to] = [SalesReport::day($first), SalesReport::day($today)];
        }

        return [$from, $to];
    }

    /** Like "talabat-sales-merchants-2026-12-01-2026-12-31". */
    public static function name(string $what, Carbon $from, Carbon $to): string
    {
        return 'talabat-'.preg_replace('/[^A-Za-z0-9-]/', '', $what).'-'.$from->toDateString().'-'.$to->toDateString();
    }
}
