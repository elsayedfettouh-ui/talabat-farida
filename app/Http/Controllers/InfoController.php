<?php

namespace App\Http\Controllers;

use App\Content\Content;
use App\Models\Governorate;
use App\Models\MerchantShippingRate;
use App\Models\Setting;
use App\Orders\ShippingRates;
use App\Support\Amount;
use Illuminate\Contracts\View\View;

/**
 * The store's content pages (D-015, D-025). Their texts come from /admin/content (docs/15-pre-launch.md,
 * part 13), the buyer terms included (D-331); the phone, WhatsApp and email from the settings (D-337).
 */
class InfoController extends Controller
{
    public const PAGES = ['about', 'contact', 'returns', 'shipping', 'privacy', 'terms'];

    public function __invoke(string $page): View
    {
        $content = Content::get($page);
        $data = [
            'page' => $page,
            'title' => __('store.info.pages.'.$page),
            'description' => $content['fields']['description'],
            'content' => $content,
        ];

        if ($page === 'contact') {
            $data += [
                'phone' => Setting::read('contact_phone') ?: null,
                'whatsapp' => Setting::read('contact_whatsapp') ?: null,
                'email' => Setting::read('contact_email') ?: null,
            ];
        }
        if ($page === 'shipping') {
            $data += [
                'governorates' => $governorates = Governorate::forCheckout(),
                // By weight, and a merchant may set its own prices (docs/14-egypt.md, part 5.1, D-510, D-511).
                'extra' => $governorates->contains(fn (Governorate $g) => Amount::milli($g->extra_kg_fee) > 0),
                'baseKg' => ShippingRates::baseKg(),
                'ownPrices' => MerchantShippingRate::query()->exists(),
                'carrier' => Setting::read('shipping_carrier') ?: null,
                // The line under the table on the shipping tax (docs/15-pre-launch.md, part 18, D-392).
                'taxRate' => $this->rate((string) Setting::read('tax_rate', '0.00')),
            ];
        }

        return view('pages.info.'.$page, $data);
    }

    /** The tax rate as the buyer reads it: 14.00 is "14", 12.50 is "12.5", and zero is null (no line). */
    private function rate(string $stored): ?string
    {
        $rate = str_contains($stored, '.') ? rtrim(rtrim($stored, '0'), '.') : $stored;

        return in_array($rate, ['', '0'], true) ? null : $rate;
    }
}
