<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Admin\Commission;
use App\Admin\OwnerStore;
use App\Enums\CommissionType;
use App\Enums\ReviewStatus;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\Governorate;
use App\Models\MerchantOrder;
use App\Models\MerchantShippingRate;
use App\Models\Product;
use App\Models\ProductRevision;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\SpecialRequest;
use App\Orders\FreeShipping;
use App\Orders\OrderAlerts;
use App\Orders\ShippingRates;
use App\Orders\SpecialRefund;
use App\Orders\SpecialRequests;
use App\Stock\LowStock;
use App\Support\Currency;
use App\Support\Digits;
use App\Support\Money;
use App\Support\ShareImage;
use App\Support\SocialLinks;
use App\Support\Tracking;
use App\Support\WhatsApp;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Store settings (docs/08-admin.md, part 2.12): currency (D-096), tax rate (D-072),
 * default commission (D-099), the owner store's tax (D-095), who keeps the shipping
 * (D-232), the shipping company shown on the shipping page (D-233) and the contact email
 * (D-227). Prices per governorate are on the shipping page (docs/14-egypt.md, part 5).
 * The share picture, the WhatsApp number and the account links are part 16 of
 * docs/15-pre-launch.md (D-360 to D-366).
 */
class Settings extends Component
{
    use AdminScreen;
    use WithFileUploads;

    public const NEEDS = 'primary';

    public string $currency = '';

    public string $tax_rate = '';

    public string $commission_type = '';

    public string $commission_value = '';

    public bool $tax_enabled = false;

    public string $vat_number = '';

    public string $shipping_fee_to = MerchantOrder::SHIPPING_TO_MERCHANT;

    public string $shipping_carrier = '';

    /** Free shipping for orders from this amount; empty turns it off (docs/15-pre-launch.md, part 23.2, D-423). */
    public string $free_shipping_from = '';

    /** Shipping by weight: the kilograms the first price covers, and the most a merchant may charge (docs/14-egypt.md, part 5.1, D-510, D-512). */
    public string $shipping_base_kg = '';

    public string $shipping_max_fee = '';

    public string $shipping_max_extra_kg_fee = '';

    public string $contact_email = '';

    /** The phone and WhatsApp on the contact page (docs/15-pre-launch.md, part 13.6, D-337). */
    public string $contact_phone = '';

    public string $contact_whatsapp = '';

    /** Who gets an email on every new order, with commas between them (docs/14-egypt.md, part 4, D-520). */
    public string $order_alert_emails = '';

    /** Links to the store's accounts, shown in the footer (part 16.7). */
    public string $social_facebook = '';

    public string $social_instagram = '';

    public string $social_tiktok = '';

    /** Traffic measurement: empty turns the tool off (docs/15-pre-launch.md, part 22.2, D-402). */
    public string $meta_pixel_id = '';

    public string $ga4_id = '';

    /** A new store picture for shared links (part 16.5). */
    public $shareUpload = null;

    /** Published variants at or under it are "low" in the reports (D-286, docs/16-reports.md, part 2.4). */
    public string $low_stock_threshold = '';

    /** Special requests: the deposit's percent of the price, and how long they take (docs/15-pre-launch.md, part 58, D-547, D-549). */
    public string $special_deposit_percent = '';

    public string $special_days = '';

    /** The cancel terms of special requests, by their settings keys (docs/15-pre-launch.md, part 58.10, D-557). */
    public string $special_refund_free_days = '';

    public string $special_refund_mid_days = '';

    public string $special_refund_mid_percent = '';

    public string $special_refund_late_percent = '';

    public const SHARE_MAX_KB = 5120;

    public function mount(): void
    {
        $this->fill($this->current());
    }

    /** Values as the form shows them. */
    private function current(): array
    {
        $owner = OwnerStore::get();
        [$type, $value] = Commission::defaults();

        return [
            'currency' => Currency::code(),
            'tax_rate' => (string) Setting::read('tax_rate', '0.00'),
            'commission_type' => $type,
            'commission_value' => $value,
            'tax_enabled' => $owner->tax_enabled,
            'vat_number' => (string) $owner->vat_number,
            'shipping_fee_to' => (string) Setting::read('shipping_fee_to', MerchantOrder::SHIPPING_TO_MERCHANT),
            'shipping_carrier' => (string) Setting::read('shipping_carrier', ''),
            'free_shipping_from' => FreeShipping::stored() === null ? '' : Money::fromStored(FreeShipping::stored()),
            'shipping_base_kg' => (string) ShippingRates::baseKg(),
            'shipping_max_fee' => self::amount(ShippingRates::MAX_FEE),
            'shipping_max_extra_kg_fee' => self::amount(ShippingRates::MAX_EXTRA_KG),
            'contact_email' => (string) Setting::read('contact_email', ''),
            'contact_phone' => (string) Setting::read('contact_phone', ''),
            'contact_whatsapp' => (string) Setting::read('contact_whatsapp', ''),
            'order_alert_emails' => implode(', ', OrderAlerts::emails()),
            'social_facebook' => (string) Setting::read('social_facebook', ''),
            'social_instagram' => (string) Setting::read('social_instagram', ''),
            'social_tiktok' => (string) Setting::read('social_tiktok', ''),
            'meta_pixel_id' => (string) Setting::read('meta_pixel_id', ''),
            'ga4_id' => (string) Setting::read('ga4_id', ''),
            'low_stock_threshold' => (string) LowStock::threshold(),
            'special_deposit_percent' => (string) SpecialRequests::percent(),
            'special_days' => SpecialRequests::days(),
            ...collect(SpecialRefund::current())->mapWithKeys(fn (int $n, string $name) => [SpecialRefund::KEYS[$name] => (string) $n])->all(),
        ];
    }

    public function save(): void
    {
        $this->vat_number = trim($this->vat_number);
        $this->shipping_carrier = trim($this->shipping_carrier);
        $this->free_shipping_from = trim(Digits::western($this->free_shipping_from));
        foreach (['shipping_base_kg', 'shipping_max_fee', 'shipping_max_extra_kg_fee'] as $key) {
            $this->{$key} = trim(Digits::western($this->{$key}));
        }
        $this->contact_email = mb_strtolower(trim($this->contact_email));
        $this->order_alert_emails = implode(', ', OrderAlerts::split($this->order_alert_emails));
        $this->contact_phone = preg_replace('/\s+/', '', Digits::western($this->contact_phone));
        $this->contact_whatsapp = WhatsApp::clean($this->contact_whatsapp);
        foreach (array_keys(SocialLinks::ACCOUNTS) as $key) {
            $this->{$key} = trim($this->{$key});
        }
        $this->low_stock_threshold = trim(Digits::western($this->low_stock_threshold));
        $this->special_deposit_percent = str_replace(['%', '٪', ' '], '', Digits::western($this->special_deposit_percent));
        $this->special_days = trim(Digits::western($this->special_days));
        foreach (SpecialRefund::KEYS as $key) {
            $this->{$key} = str_replace(['%', '٪', ' '], '', Digits::western($this->{$key}));
        }
        $this->meta_pixel_id = preg_replace('/\s+/', '', Digits::western($this->meta_pixel_id));
        $this->ga4_id = mb_strtoupper(trim($this->ga4_id));
        $decimals = isset(Currency::LIST[$this->currency]) ? Currency::decimals($this->currency) : 2;
        $rules = [
            'currency' => ['required', Rule::in(array_keys(Currency::LIST))],
            'tax_rate' => ['required', 'regex:/^\d{1,3}(\.\d{1,2})?$/', 'numeric', 'max:100'],
            'commission_type' => ['nullable', 'in:percent,fixed'],
            'tax_enabled' => ['boolean'],
            // The Egyptian tax registration number: 9 digits (docs/14-egypt.md, part 7).
            'vat_number' => [Rule::requiredIf($this->tax_enabled), 'nullable', 'regex:/^\d{9}$/'],
            'shipping_fee_to' => ['required', Rule::in([MerchantOrder::SHIPPING_TO_MERCHANT, MerchantOrder::SHIPPING_TO_STORE])],
            'shipping_carrier' => ['nullable', 'string', 'max:100'],
            'free_shipping_from' => ['nullable', 'regex:/^\d{1,9}(\.\d{1,'.$decimals.'})?$/', 'numeric', 'gt:0'],
            'shipping_base_kg' => ['required', 'regex:/^\d{1,3}$/', 'integer', 'min:1', 'max:100'],
            'shipping_max_fee' => ['nullable', 'regex:/^\d{1,9}(\.\d{1,'.$decimals.'})?$/', 'numeric', 'gt:0'],
            'shipping_max_extra_kg_fee' => ['nullable', 'regex:/^\d{1,9}(\.\d{1,'.$decimals.'})?$/', 'numeric'],
            'contact_email' => ['nullable', 'email:rfc', 'max:191'],
            'order_alert_emails' => ['nullable', 'string', 'max:1000', function (string $attribute, mixed $value, \Closure $fail) {
                $emails = OrderAlerts::split((string) $value);
                $bad = collect($emails)->first(fn (string $email) => Validator::make(['e' => $email], ['e' => 'email:rfc,strict|max:191'])->fails());
                if ($bad !== null) {
                    $fail(__('admin.settings.order_alert_emails_invalid', ['email' => $bad]));
                } elseif (count($emails) > OrderAlerts::MAX) {
                    $fail(__('admin.settings.order_alert_emails_max'));
                }
            }],
            // An Egyptian mobile: 11 digits starting with 01, like the checkout phone.
            'contact_phone' => ['nullable', 'regex:/^01\d{9}$/'],
            // Egyptian or international with + and the country code (D-363).
            'contact_whatsapp' => ['nullable', 'regex:'.WhatsApp::PATTERN],
            'low_stock_threshold' => ['required', 'regex:/^\d{1,4}$/', 'integer', 'min:0', 'max:1000'],
            'special_deposit_percent' => ['required', 'regex:/^\d{1,3}$/', 'integer', 'min:1', 'max:100'],
            'special_days' => ['required', 'string', 'max:50'],
            'special_refund_free_days' => ['required', 'regex:/^\d{1,3}$/', 'integer', 'min:1', 'max:60'],
            'special_refund_mid_days' => ['required', 'regex:/^\d{1,3}$/', 'integer', 'gt:special_refund_free_days', 'max:90'],
            'special_refund_mid_percent' => ['required', 'regex:/^\d{1,3}$/', 'integer', 'min:1', 'max:100'],
            'special_refund_late_percent' => ['required', 'regex:/^\d{1,3}$/', 'integer', 'gte:special_refund_mid_percent', 'max:100'],
            'meta_pixel_id' => ['nullable', 'regex:'.Tracking::META_PATTERN],
            'ga4_id' => ['nullable', 'regex:'.Tracking::GA_PATTERN],
        ];
        if ($this->commission_type !== '') {
            $rules['commission_value'] = Commission::rules($this->commission_type)['commission_value'];
        }
        foreach (array_keys(SocialLinks::ACCOUNTS) as $key) {
            $rules[$key] = ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail) use ($key) {
                if (! SocialLinks::allowed($key, (string) $value)) {
                    $fail(__('admin.settings.social_host', ['host' => SocialLinks::ACCOUNTS[$key][0]]));
                }
            }];
        }
        $this->validate($rules, [
            'contact_whatsapp.regex' => __('admin.settings.contact_whatsapp_invalid'),
            'meta_pixel_id.regex' => __('admin.settings.meta_pixel_invalid'),
            'ga4_id.regex' => __('admin.settings.ga4_invalid'),
            'special_refund_mid_days.gt' => __('special.admin.refund_days_order'),
            'special_refund_late_percent.gte' => __('special.admin.refund_percent_order'),
        ], self::labels());

        // A two-decimal currency cannot show amounts saved with a third decimal (D-110).
        if ($decimals < 3 && ($count = $this->amountsNotFitting($decimals)) > 0) {
            $this->addError('currency', trans_choice('admin.settings.currency_blocked', $count, ['count' => $count]));

            return;
        }

        $before = $this->current();
        DB::transaction(function () use ($before) {
            Setting::write('currency', $this->currency);
            Setting::write('tax_rate', $this->rate($this->tax_rate));
            if ($this->commission_type === '') {
                Setting::write('default_commission_type', null);
                Setting::write('default_commission_value', null);
            } else {
                Setting::write('default_commission_type', $this->commission_type);
                Setting::write('default_commission_value', Money::toStored($this->commission_value));
            }
            Setting::write('shipping_fee_to', $this->shipping_fee_to);
            Setting::write('shipping_carrier', $this->shipping_carrier === '' ? null : $this->shipping_carrier);
            Setting::write(FreeShipping::KEY, $this->free_shipping_from === '' ? null : Money::toStored($this->free_shipping_from));
            Setting::write(ShippingRates::BASE_KG, (string) (int) $this->shipping_base_kg);
            Setting::write(ShippingRates::MAX_FEE, $this->shipping_max_fee === '' ? null : Money::toStored($this->shipping_max_fee));
            Setting::write(ShippingRates::MAX_EXTRA_KG, $this->shipping_max_extra_kg_fee === '' ? null : Money::toStored($this->shipping_max_extra_kg_fee));
            Setting::write('contact_email', $this->contact_email === '' ? null : $this->contact_email);
            Setting::write(OrderAlerts::KEY, $this->order_alert_emails === '' ? null : $this->order_alert_emails);
            Setting::write('contact_phone', $this->contact_phone === '' ? null : $this->contact_phone);
            Setting::write('contact_whatsapp', $this->contact_whatsapp === '' ? null : $this->contact_whatsapp);
            foreach (array_keys(SocialLinks::ACCOUNTS) as $key) {
                Setting::write($key, $this->{$key} === '' ? null : $this->{$key});
            }
            Setting::write(LowStock::KEY, (string) (int) $this->low_stock_threshold);
            Setting::write(SpecialRequests::PERCENT, (string) (int) $this->special_deposit_percent);
            Setting::write(SpecialRequests::DAYS, $this->special_days);
            foreach (SpecialRefund::KEYS as $key) {
                Setting::write($key, (string) (int) $this->{$key});
            }
            Setting::write('meta_pixel_id', $this->meta_pixel_id === '' ? null : $this->meta_pixel_id);
            Setting::write('ga4_id', $this->ga4_id === '' ? null : $this->ga4_id);

            OwnerStore::get()->forceFill([
                'tax_enabled' => $this->tax_enabled,
                'vat_number' => $this->vat_number === '' ? null : $this->vat_number,
            ])->save();

            $after = $this->current();
            $changes = [];
            foreach (self::labels() as $key => $label) {
                $old = $this->shown($key, $before[$key]);
                $new = $this->shown($key, $after[$key]);
                if ((string) $old !== (string) $new) {
                    $changes[$label] = [$old === '' ? null : $old, $new === '' ? null : $new];
                }
            }
            if ($changes) {
                Audit::record('settings.update', 'setting', $changes);
            }
        });

        $this->fill($this->current());
        $this->dispatch('form-saved');
        $this->dispatch('toast', message: __('admin.saved'));
    }

    /** Save the uploaded picture as the store picture for shared links (part 16.5, D-361). */
    public function saveShareImage(): void
    {
        $this->validate(
            ['shareUpload' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::SHARE_MAX_KB]],
            [
                'shareUpload.image' => __('admin.product.errors.photo_type'),
                'shareUpload.mimes' => __('admin.product.errors.photo_type'),
                'shareUpload.max' => __('admin.settings.share_size'),
            ],
            ['shareUpload' => __('admin.settings.share_image')],
        );
        try {
            ShareImage::save($this->shareUpload);
        } catch (ValidationException $e) {
            $this->addError('shareUpload', collect($e->errors())->flatten()->first());

            return;
        }
        $this->shareUpload = null;
        Audit::record('settings.update', 'setting', [__('admin.settings.share_image') => [null, __('admin.settings.share_new')]]);
        $this->dispatch('toast', message: __('admin.saved'));
    }

    public function resetShareImage(): void
    {
        if (! ShareImage::custom()) {
            return;
        }
        ShareImage::reset();
        Audit::record('settings.update', 'setting', [__('admin.settings.share_image') => [null, __('admin.settings.share_default')]]);
        $this->dispatch('toast', message: __('admin.saved'));
    }

    /** @return array<string, string> */
    private static function labels(): array
    {
        return [
            'currency' => __('admin.settings.currency'),
            'tax_rate' => __('admin.settings.tax_rate'),
            'commission_type' => __('admin.commission_type'),
            'commission_value' => __('admin.commission_value'),
            'tax_enabled' => __('admin.settings.owner_tax'),
            'vat_number' => __('admin.settings.owner_vat'),
            'shipping_fee_to' => __('admin.settings.shipping_fee_to'),
            'shipping_carrier' => __('admin.settings.shipping_carrier'),
            'free_shipping_from' => __('admin.settings.free_shipping_label'),
            'shipping_base_kg' => __('admin.settings.shipping_base_kg'),
            'shipping_max_fee' => __('admin.settings.shipping_max_fee'),
            'shipping_max_extra_kg_fee' => __('admin.settings.shipping_max_extra_kg_fee'),
            'contact_email' => __('admin.settings.contact_email'),
            'contact_phone' => __('admin.settings.contact_phone'),
            'contact_whatsapp' => __('admin.settings.contact_whatsapp'),
            'order_alert_emails' => __('admin.settings.order_alert_emails'),
            'social_facebook' => __('admin.settings.social_facebook'),
            'social_instagram' => __('admin.settings.social_instagram'),
            'social_tiktok' => __('admin.settings.social_tiktok'),
            'low_stock_threshold' => __('admin.settings.low_stock'),
            'special_deposit_percent' => __('special.admin.percent'),
            'special_days' => __('special.admin.days'),
            ...collect(SpecialRefund::KEYS)->mapWithKeys(fn (string $key) => [$key => __('special.admin.'.$key)])->all(),
            'meta_pixel_id' => __('admin.settings.meta_pixel'),
            'ga4_id' => __('admin.settings.ga4'),
        ];
    }

    /** A value as the log shows it. */
    private function shown(string $key, mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? __('admin.yes') : __('admin.no'),
            $key === 'shipping_fee_to' => __('admin.settings.shipping_to.'.$value),
            default => (string) $value,
        };
    }

    /** "15" to "15.00". */
    private function rate(string $value): string
    {
        [$whole, $part] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole).'.'.str_pad($part, 2, '0');
    }

    /** A stored amount as the form shows it, or empty. */
    private static function amount(string $key): string
    {
        $stored = (string) Setting::read($key, '');

        return $stored === '' ? '' : Money::fromStored($stored);
    }

    /** Products, edits waiting, special requests and shipping prices, the merchants' too, that need a third decimal. */
    private function amountsNotFitting(int $decimals): int
    {
        $fits = fn ($price, $compare) => Money::fits($price, $decimals) && ($compare === null || Money::fits($compare, $decimals));
        $variants = ProductVariant::query()->get(['product_id', 'price', 'compare_at_price'])
            ->reject(fn ($v) => $fits($v->price, $v->compare_at_price))
            ->pluck('product_id');
        // Edits waiting for review count too, or they would be approved with a third decimal (docs/13-merchant.md, part 8).
        $edits = ProductRevision::query()->where('status', ReviewStatus::Pending)->get(['product_id', 'data'])
            ->reject(fn ($r) => collect($r->data['variants'] ?? [])->every(fn ($v) => $fits($v['price'], $v['compare_at_price'] ?? null)))
            ->pluck('product_id');
        $markets = Product::query()->whereNotNull('market_price')->get(['id', 'market_price'])
            ->reject(fn ($p) => Money::fits($p->market_price, $decimals))->pluck('id');
        $products = $variants->merge($edits)->merge($markets)->unique()->count();
        $fees = Governorate::query()->get(['shipping_fee', 'extra_kg_fee'])
            ->concat(MerchantShippingRate::query()->get(['shipping_fee', 'extra_kg_fee']))
            ->reject(fn ($rate) => Money::fits($rate->shipping_fee, $decimals) && Money::fits($rate->extra_kg_fee, $decimals))->count();

        $requests = SpecialRequest::query()->get(['budget', 'price', 'deposit'])
            ->reject(fn ($r) => collect([$r->budget, $r->price, $r->deposit])->filter()->every(fn ($amount) => Money::fits($amount, $decimals)))->count();

        return $products + $fees + $requests;
    }

    public function render(): View
    {
        return view('livewire.admin.settings', [
            'currencies' => Currency::LIST,
            'types' => CommissionType::cases(),
            'share' => ShareImage::store(),
            'shareCustom' => ShareImage::custom(),
        ]);
    }
}
