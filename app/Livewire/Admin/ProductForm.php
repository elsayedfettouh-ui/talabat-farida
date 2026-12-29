<?php

namespace App\Livewire\Admin;

use App\Admin\Commission;
use App\Admin\ProductData;
use App\Admin\ProductEditor;
use App\Admin\StaleState;
use App\Enums\MerchantStatus;
use App\Http\Middleware\AdminCan;
use App\Http\Middleware\MerchantCan;
use App\Livewire\Admin\Concerns\PicksCommission;
use App\Merchant\ProductSubmit;
use App\Models\Category;
use App\Models\MerchantUser;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Currency;
use App\Support\Digits;
use App\Support\Money;
use App\Support\ProductImages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The product form (docs/08-admin.md, part 3). Used for the owner's own products
 * (part 2.7, live at once) and for a super admin edit of a merchant product
 * (part 2.8, with the commission). Section 13 uses the same fields.
 */
class ProductForm extends Component
{
    use PicksCommission;
    use WithFileUploads;

    public const MAX_IMAGES = 8;

    /** 10 MB a photo (D-351); the store keeps smaller copies (part 15). */
    public const MAX_PHOTO_KB = 10240;

    public const MAX_OPTIONS = 2;

    private const BLANK_OPTION = ['name' => '', 'values' => '', 'name_en' => '', 'values_en' => ''];

    #[Locked]
    public ?int $productId = null;

    /** A super admin edit of a merchant product (part 2.8), with the commission. */
    #[Locked]
    public bool $merchantProduct = false;

    /** The merchant's own form (docs/13-merchant.md, part 3.4): no commission, saved for review. */
    #[Locked]
    public bool $forMerchant = false;

    public string $name = '';

    public string $description = '';

    public string $category_id = '';

    /** Kilograms with the packaging, and the parcel's size in centimetres: shipping is priced on them (docs/14-egypt.md, part 5.1, D-510). */
    public string $weight = '';

    public string $length = '';

    public string $width = '';

    public string $height = '';

    /** Centimetres a side may have. */
    public const MAX_SIDE = 500;

    public bool $has_variants = false;

    /** @var list<array{name: string, values: string, name_en: string, values_en: string}> Values typed with commas, e.g. "أحمر، أزرق", the English ones in the same order. */
    public array $options = [];

    /** @var list<array{id: ?int, values: list<string>, sku: string, price: string, compare_at_price: string, qty: string}> */
    public array $variants = [];

    /** @var list<array{id: ?int, path: ?string, photo: ?int}> In display order; photo points into. */
    public array $images = [];

    /** @var list<TemporaryUploadedFile> */
    public array $photos = [];

    /** @var list<TemporaryUploadedFile> The files just picked in the file field. */
    public array $newPhotos = [];

    /** "وارد الخليج" (docs/15-pre-launch.md, part 35): the super admin's form only, never the merchant's (D-474). */
    public bool $from_gulf = false;

    /** Sold on request when it runs out, and its own time to bring it (docs/15-pre-launch.md, part 58.7, D-551): the store's own products only. */
    public bool $on_request = false;

    public string $on_request_days = '';

    /** The brand for search engines (docs/15-pre-launch.md, part 45, D-525): the super admin's form only. */
    public string $brand = '';

    /** The lowest price elsewhere (docs/15-pre-launch.md, part 56, D-543): the super admin's form only, for a product without variants. */
    public string $market_price = '';

    /** The English texts for the English pages (docs/15-pre-launch.md, part 54, D-540): the super admin's form only. */
    public string $name_en = '';

    public string $description_en = '';

    /** The longest brand Google takes. */
    public const MAX_BRAND = 70;

    /** On every request; the merchant's own form is checked in merchantUser() (docs/08-admin.md, part 6.1, D-509). */
    public function booted(): void
    {
        if (! $this->forMerchant) {
            AdminCan::check($this->merchantProduct ? 'review' : 'store');
        }
    }

    public function mount(?Product $product = null, bool $forMerchant = false): void
    {
        $this->forMerchant = $forMerchant;
        if (! $product?->exists) {
            $this->variants = [$this->blankVariant([], [])];

            return;
        }

        $this->productId = $product->id;
        $this->merchantProduct = ! $forMerchant && ! $product->merchant->is_owner;
        $this->from_gulf = (bool) $product->from_gulf;
        $this->on_request = $product->merchant->is_owner && $product->on_request;
        $this->on_request_days = $product->merchant->is_owner ? (string) $product->on_request_days : '';
        $this->brand = $forMerchant ? '' : (string) $product->brand;
        $this->market_price = $forMerchant || $product->market_price === null ? '' : Money::fromStored($product->market_price);
        $this->name_en = $forMerchant ? '' : (string) $product->name_en;
        $this->description_en = $forMerchant ? '' : (string) $product->description_en;
        // The merchant goes on from the edit that waits for review, if any (docs/13-merchant.md, part 3.4).
        $data = $forMerchant ? ($product->pendingRevision()->first()?->data ?? ProductData::from($product)) : ProductData::from($product);

        $this->name = $data['name'];
        $this->description = $data['description'];
        $this->category_id = (string) $data['category_id'];
        $this->weight = $data['weight'] === null ? '' : rtrim(rtrim($data['weight'], '0'), '.');
        foreach (['length', 'width', 'height'] as $side) {
            $this->{$side} = (string) ($data[$side] ?? '');
        }
        $this->has_variants = $data['has_variants'];
        $english = $forMerchant ? [] : ($product->options_en ?? []);
        $this->options = array_map(fn ($o) => [
            'name' => $o['name'],
            'values' => implode('، ', $o['values']),
            'name_en' => $english[$o['name']] ?? '',
            // All of them or none, so each stays beside its Arabic one.
            'values_en' => array_diff($o['values'], array_keys($english)) ? '' : implode(', ', array_map(fn ($v) => $english[$v], $o['values'])),
        ], $data['options']);
        // A kept variant shows its quantity now, even when the waiting edit holds an older one (D-282).
        $current = ProductVariant::withTrashed()->whereIn('id', array_filter(array_column($data['variants'], 'id')))->pluck('qty', 'id');
        $this->variants = array_map(fn ($v) => [
            'id' => $v['id'],
            'values' => $v['values'],
            'sku' => $v['sku'],
            'price' => Money::fromStored($v['price']),
            'compare_at_price' => $v['compare_at_price'] === null ? '' : Money::fromStored($v['compare_at_price']),
            'qty' => (string) (isset($v['id']) && $current->has($v['id']) ? $current[$v['id']] : $v['qty']),
        ], $data['variants']);
        $this->images = array_map(fn ($i) => ['id' => $i['id'], 'path' => $i['path'], 'photo' => null], $data['images']);

        if ($this->merchantProduct && $product->commission_type) {
            $this->commission_type = $product->commission_type->value;
            $this->commission_value = Commission::inputValue($product->commission_type, $product->commission_value);
        }
    }

    public function updatedNewPhotos(): void
    {
        // A refused file is dropped, so the next pick is checked on its own (docs/10-testing.md, BUG-005).
        try {
            $this->validate(
                ['newPhotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_PHOTO_KB, function (string $attribute, mixed $file, \Closure $fail) {
                    // Too many pixels to shrink on the server (docs/15-pre-launch.md, part 15.3).
                    $size = $file instanceof UploadedFile ? @getimagesize((string) $file->getRealPath()) : false;
                    if ($size && $size[0] * $size[1] > ProductImages::MAX_PIXELS) {
                        $fail(__('admin.product.errors.photo_pixels'));
                    }
                }]],
                [
                    'newPhotos.*.image' => __('admin.product.errors.photo_type'),
                    'newPhotos.*.mimes' => __('admin.product.errors.photo_type'),
                    'newPhotos.*.max' => __('admin.product.errors.photo_size'),
                ],
                ['newPhotos.*' => __('admin.product.images')],
            );
        } catch (ValidationException $e) {
            $this->newPhotos = [];

            throw $e;
        }

        foreach ($this->newPhotos as $file) {
            if (count($this->images) >= self::MAX_IMAGES) {
                $this->addError('images', __('admin.product.errors.images'));
                break;
            }
            $this->photos[] = $file;
            $this->images[] = ['id' => null, 'path' => null, 'photo' => count($this->photos) - 1];
        }
        $this->newPhotos = [];
    }

    public function moveImage(int $index, int $step): void
    {
        $to = $index + $step;
        if (isset($this->images[$index], $this->images[$to])) {
            [$this->images[$index], $this->images[$to]] = [$this->images[$to], $this->images[$index]];
        }
    }

    public function removeImage(int $index): void
    {
        unset($this->images[$index]);
        $this->images = array_values($this->images);
    }

    public function addOption(): void
    {
        if (count($this->options) < self::MAX_OPTIONS) {
            $this->options[] = self::BLANK_OPTION;
        }
    }

    public function removeOption(int $index): void
    {
        unset($this->options[$index]);
        $this->options = array_values($this->options);
        $this->rebuildVariants();
    }

    public function updatedHasVariants(): void
    {
        if ($this->has_variants && ! $this->options) {
            $this->options = [self::BLANK_OPTION];
        }
        $this->rebuildVariants();
    }

    public function updatedOptions(): void
    {
        $this->rebuildVariants();
    }

    /** One row per combination of values; rows already typed keep their numbers. */
    private function rebuildVariants(): void
    {
        $combos = [[]];
        if ($this->has_variants) {
            foreach ($this->options as $option) {
                $values = self::split($option['values']);
                if (! $values) {
                    continue;
                }
                $next = [];
                foreach ($combos as $combo) {
                    foreach ($values as $value) {
                        $next[] = [...$combo, $value];
                    }
                }
                $combos = $next;
            }
        }

        $byKey = [];
        foreach ($this->variants as $row) {
            $byKey[implode('|', $row['values'])] ??= $row;
        }
        $first = $this->variants[0] ?? null;

        $rows = [];
        foreach ($combos as $combo) {
            $key = implode('|', $combo);
            if (isset($byKey[$key])) {
                $rows[] = $byKey[$key];
            } elseif ($combo === [] && $first) {
                $rows[] = ['values' => []] + $first;
            } else {
                $rows[] = $this->blankVariant($combo, array_column($rows, 'sku'));
            }
        }
        $this->variants = $rows;
    }

    private function blankVariant(array $values, array $taken): array
    {
        $taken = [...$taken, ...array_column($this->variants, 'sku')];

        return ['id' => null, 'values' => $values, 'sku' => ProductData::nextSku($taken), 'price' => '', 'compare_at_price' => '', 'qty' => '0'];
    }

    /** "أحمر، أزرق" or "أحمر, أزرق" to ["أحمر", "أزرق"]. */
    private static function split(string $values): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[،,]/u', $values)), fn ($v) => $v !== '')));
    }

    public function save()
    {
        if ($this->forMerchant) {
            $this->merchantUser();
        }
        $this->rebuildVariants();
        foreach (['weight', 'length', 'width', 'height'] as $field) {
            $this->{$field} = trim(Digits::western($this->{$field}));
        }
        $this->brand = Str::squish($this->brand);
        $this->on_request_days = Str::squish(Digits::western($this->on_request_days));
        $this->market_price = $this->has_variants || $this->forMerchant ? '' : trim(Digits::western($this->market_price));
        $money = 'regex:/^\d{1,9}(\.\d{1,'.Currency::decimals().'})?$/';

        $rules = [
            'name' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'weight' => ['required', 'regex:/^\d{1,5}(\.\d{1,3})?$/', 'numeric', 'gt:0'],
            // All three sides or none.
            'length' => ['nullable', 'required_with:width,height', 'integer', 'min:1', 'max:'.self::MAX_SIDE],
            'width' => ['nullable', 'required_with:length,height', 'integer', 'min:1', 'max:'.self::MAX_SIDE],
            'height' => ['nullable', 'required_with:length,width', 'integer', 'min:1', 'max:'.self::MAX_SIDE],
            'brand' => ['nullable', 'string', 'max:'.self::MAX_BRAND],
            'market_price' => ['nullable', $money],
            'on_request_days' => ['nullable', 'string', 'max:50'],
            'name_en' => ['nullable', 'string', 'max:200'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.sku' => ['required', 'regex:/^[A-Za-z0-9-]{1,50}$/'],
            'variants.*.price' => ['required', $money, 'not_regex:/^0+(\.0*)?$/'],
            'variants.*.compare_at_price' => ['nullable', $money],
            'variants.*.qty' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
        if ($this->has_variants) {
            $rules['options'] = ['required', 'array', 'min:1', 'max:'.self::MAX_OPTIONS];
            $rules['options.*.name'] = ['required', 'string', 'max:50', 'distinct'];
            $rules['options.*.values'] = ['required', 'string', 'max:1000'];
            $rules['options.*.name_en'] = ['nullable', 'string', 'max:50'];
            $rules['options.*.values_en'] = ['nullable', 'string', 'max:1000'];
        }
        if ($this->merchantProduct) {
            $this->guardCommission(Product::query()->findOrFail($this->productId));
            $rules += Commission::rules($this->commission_type);
        }

        $this->withValidator(fn (Validator $v) => $v->after(fn (Validator $v) => $this->extraChecks($v)))
            ->validate($rules, [], $this->attributeNames());

        $data = [
            'name' => trim($this->name),
            'description' => trim($this->description),
            'category_id' => (int) $this->category_id,
            'weight' => Money::toStored($this->weight),
            'length' => $this->length === '' ? null : (int) $this->length,
            'width' => $this->width === '' ? null : (int) $this->width,
            'height' => $this->height === '' ? null : (int) $this->height,
            'has_variants' => $this->has_variants,
            'options' => $this->has_variants
                ? array_values(array_filter(array_map(fn ($o) => ['name' => trim($o['name']), 'values' => self::split($o['values'])], $this->options), fn ($o) => $o['values']))
                : [],
            'variants' => array_map(fn ($v) => [
                'id' => $v['id'],
                'sku' => $v['sku'],
                'values' => $this->has_variants ? $v['values'] : [],
                'price' => Money::toStored($v['price']),
                'compare_at_price' => $v['compare_at_price'] === '' ? null : Money::toStored($v['compare_at_price']),
                'qty' => (int) $v['qty'],
            ], $this->variants),
            'images' => [],
        ];
        $images = array_map(fn ($i) => ['id' => $i['id'], 'path' => $i['path'], 'file' => $i['photo'] === null ? null : $this->photos[$i['photo']]], $this->images);

        $product = $this->productId ? Product::query()->findOrFail($this->productId) : null;
        if ($this->forMerchant) {
            return $this->saveForMerchant($product, $data, $images);
        }
        $market = $this->market_price === '' ? '' : Money::toStored($this->market_price);
        try {
            $product = $this->merchantProduct
                ? ProductEditor::saveMerchant($product, $data, $images, Commission::fromInput($this->commission_type, $this->commission_value), $this->from_gulf, $this->brand, $this->english(), $market)
                : ProductEditor::saveStore($product, $data, $images, $this->from_gulf, $this->brand, $this->english(), $market,
                    ['on_request' => $this->on_request, 'on_request_days' => $this->on_request_days ?: null]);
        } catch (StaleState $e) {
            $this->addError('state', $this->merchantProduct ? __('admin.product.blocked') : $e->getMessage());

            return null;
        }

        session()->flash('toast', __('admin.product.saved'));

        return $this->redirect($this->merchantProduct ? route('admin.products.show', $product) : route('admin.store.products'));
    }

    /** @return array{name_en: ?string, description_en: ?string, options_en: ?array<string, string>} */
    private function english(): array
    {
        $words = [];
        foreach ($this->has_variants ? $this->options : [] as $option) {
            if (trim($option['name_en'] ?? '') !== '') {
                $words[trim($option['name'])] = trim($option['name_en']);
            }
            $english = self::split($option['values_en'] ?? '');
            foreach ($english ? self::split($option['values']) : [] as $i => $value) {
                $words[$value] = $english[$i];
            }
        }

        return [
            'name_en' => trim($this->name_en) ?: null,
            'description_en' => trim($this->description_en) ?: null,
            'options_en' => $words ?: null,
        ];
    }

    private function saveForMerchant(?Product $product, array $data, array $images)
    {
        try {
            [$product, $result] = ProductSubmit::save($this->merchantUser(), $product, $data, $images);
        } catch (StaleState $e) {
            $this->addError('state', $e->getMessage());

            return null;
        }
        if ($result === ProductSubmit::UNCHANGED) {
            $this->addError('state', __('merchant.products.unchanged'));

            return null;
        }

        session()->flash('toast', __('merchant.products.saved.'.$result));

        return $this->redirect(route('merchant.products.show', $product));
    }

    /** The signed-in merchant account, still allowed to manage products (docs/13-merchant.md, part 6). */
    private function merchantUser(): MerchantUser
    {
        $user = Auth::guard('merchant')->user();
        abort_unless($user && $user->merchant->status === MerchantStatus::Approved && MerchantCan::allows($user, 'products'), 403);

        return $user;
    }

    private function extraChecks(Validator $v): void
    {
        $count = count($this->images);
        if ($count < 1 || $count > self::MAX_IMAGES) {
            $v->errors()->add('images', __('admin.product.errors.images'));
        }
        if ($this->has_variants) {
            foreach ($this->options as $i => $option) {
                if (! self::split($option['values'])) {
                    $v->errors()->add("options.$i.values", __('admin.product.errors.variants'));
                }
                // Each English value sits under its Arabic one, so they come in the same number (part 54).
                $english = self::split($option['values_en'] ?? '');
                if ($english && count($english) !== count(self::split($option['values']))) {
                    $v->errors()->add("options.$i.values_en", __('admin.product.errors.values_en'));
                }
            }
        }

        $skus = array_map(fn ($row) => strtoupper($row['sku']), $this->variants);
        $ownIds = array_filter(array_column($this->variants, 'id'));
        // SKUs in edits that wait for review are taken too (docs/13-merchant.md, part 3.4).
        $waiting = array_map('strtoupper', ProductData::revisionSkus($this->productId));
        foreach ($this->variants as $i => $row) {
            if (array_count_values($skus)[strtoupper($row['sku'])] > 1) {
                $v->errors()->add("variants.$i.sku", __('admin.product.errors.sku_twice'));
            } elseif (in_array(strtoupper($row['sku']), $waiting, true)
                || ProductVariant::withTrashed()->where('sku', $row['sku'])->whereNotIn('id', $ownIds ?: [0])->exists()) {
                $v->errors()->add("variants.$i.sku", __('admin.product.errors.sku_taken'));
            }
            if ($row['compare_at_price'] !== '' && ! $v->errors()->has("variants.$i.price") && ! $v->errors()->has("variants.$i.compare_at_price")
                && Money::toMinor($row['compare_at_price']) <= Money::toMinor($row['price'])) {
                $v->errors()->add("variants.$i.compare_at_price", __('admin.product.errors.compare_at'));
            }
        }
        if ($this->market_price !== '' && ! $v->errors()->has('market_price') && ! $v->errors()->has('variants.0.price')
            && Money::toMinor($this->market_price) <= Money::toMinor($this->variants[0]['price'])) {
            $v->errors()->add('market_price', __('admin.product.errors.market_price'));
        }
    }

    private function attributeNames(): array
    {
        return [
            'name' => __('admin.product.name'),
            'description' => __('admin.product.description'),
            'category_id' => __('admin.product.category'),
            'weight' => __('admin.product.weight'),
            'length' => __('admin.product.length'),
            'width' => __('admin.product.width'),
            'height' => __('admin.product.height'),
            'brand' => __('admin.product.brand'),
            'market_price' => __('admin.product.market_price'),
            'on_request_days' => __('admin.product.on_request_days'),
            'name_en' => __('admin.product.name_en'),
            'description_en' => __('admin.product.description_en'),
            'options.*.name_en' => __('admin.product.option_name_en'),
            'options.*.values_en' => __('admin.product.option_values_en'),
            'options.*.name' => __('admin.product.option_name'),
            'options.*.values' => __('admin.product.option_values'),
            'variants.*.sku' => __('admin.product.sku'),
            'variants.*.price' => __('admin.product.price'),
            'variants.*.compare_at_price' => __('admin.product.compare_at'),
            'variants.*.qty' => __('admin.product.qty'),
            'commission_type' => __('admin.commission_type'),
            'commission_value' => __('admin.commission_value'),
        ];
    }

    public function render(): View
    {
        return view('livewire.admin.product-form', [
            'categories' => Category::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
            'title' => $this->productId ? __('admin.product.edit_title') : __('admin.product.create_title'),
            'status' => $this->forMerchant && $this->productId ? Product::query()->whereKey($this->productId)->first()?->status : null,
        ]);
    }
}
