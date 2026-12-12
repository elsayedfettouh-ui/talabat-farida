<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Admin\ExportController as Admin;
use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\ProductVariant;
use App\Reports\Tables;
use App\Reports\Workbook;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The Excel downloads of this store's reports, statement and item cards (D-278, D-285, docs/16-reports.md, part 3).
 * Every one is this store's only; another store's variant is a 404.
 */
class ExportController extends Controller
{
    public function sales(Request $request): StreamedResponse
    {
        [$from, $to] = Admin::range($request);
        $view = in_array($request->query('view'), Tables::VIEWS, true) ? $request->query('view') : 'merchants';
        $by = $request->query('by') === 'month' ? 'month' : 'day';

        return Workbook::download(Tables::sales($view, $by, $from, $to, $request->user('merchant')->merchant_id, true), Admin::name('sales-'.$view, $from, $to));
    }

    public function statement(Request $request): StreamedResponse
    {
        [$from, $to] = Admin::range($request);
        $merchant = Merchant::withTrashed()->findOrFail($request->user('merchant')->merchant_id);

        return Workbook::download(Tables::statement($merchant, $from, $to, true), Admin::name('statement', $from, $to));
    }

    public function lowStock(Request $request): StreamedResponse
    {
        return Workbook::download(Tables::lowStock($request->user('merchant')->merchant_id, true), 'talabat-low-stock-'.now()->display()->format('Y-m-d'));
    }

    public function stock(Request $request, int $variant): StreamedResponse
    {
        $variant = ProductVariant::withTrashed()->with('product')->findOrFail($variant);
        abort_if($variant->product?->merchant_id !== $request->user('merchant')->merchant_id, 404);
        [$from, $to] = Admin::range($request);

        return Workbook::download(Tables::stockCard($variant, $from, $to, true), Admin::name('stock-'.$variant->sku, $from, $to));
    }
}
