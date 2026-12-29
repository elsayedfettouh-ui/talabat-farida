<?php

namespace App\Http\Controllers;

use App\Orders\PlaceOrder;
use App\Orders\SpecialRequests;
use App\Support\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** "Order from the Gulf": the form, and the page of one request (docs/15-pre-launch.md, part 58). */
class SpecialRequestController extends Controller
{
    public function create(Request $request): View
    {
        $item = $request->query('item');

        return view('pages.request', [
            'item' => is_string($item) ? mb_scrub($item) : '',
            'percent' => SpecialRequests::percent(),
            'days' => Language::days(SpecialRequests::days()),
        ]);
    }

    /** Its number is asked for with the phone, like an order's, when this browser does not know it. */
    public function show(SpecialRequests $requests, string $no): View|RedirectResponse
    {
        $found = $requests->open((int) $no);
        // Once it is an order it is followed as one, under the same number (part 58.9, D-555).
        if ($found?->order) {
            PlaceOrder::remember(session()->driver(), $found->order);

            return redirect()->route('track', $no);
        }

        return $found ? view('pages.request-show', ['request' => $found]) : redirect()->route('track', $no);
    }
}
