<?php

namespace App\Http\Controllers;

use App\Content\Content;
use App\Models\Governorate;
use App\Models\Setting;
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
            $data += ['governorates' => Governorate::forCheckout(), 'carrier' => Setting::read('shipping_carrier') ?: null];
        }

        return view('pages.info.'.$page, $data);
    }
}
