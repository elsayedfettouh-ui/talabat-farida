<?php

namespace App\Http\Controllers;

use App\Models\Governorate;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

/** The five static pages (D-015, D-025); contact, returns, shipping and privacy filled in docs/14-egypt.md, part 8. About waits (D-235). */
class InfoController extends Controller
{
    public const PAGES = ['about', 'contact', 'returns', 'shipping', 'privacy'];

    /** The store's phone and WhatsApp (D-227). */
    public const PHONE = '01011895398';

    public function __invoke(string $page): View
    {
        $data = [
            'page' => $page,
            'title' => __('store.info.pages.'.$page),
            'description' => __('store.info.descriptions.'.$page),
        ];

        if ($page === 'contact') {
            $data += ['phone' => self::PHONE, 'whatsapp' => '2'.self::PHONE, 'email' => Setting::read('contact_email') ?: null];
        }
        if ($page === 'shipping') {
            $data += ['governorates' => Governorate::forCheckout(), 'carrier' => Setting::read('shipping_carrier') ?: null];
        }

        return view('pages.info.'.$page, $data);
    }
}
