<?php

namespace App\Livewire\Admin\Concerns;

use App\Admin\Commission;
use App\Http\Middleware\AdminCan;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

/**
 * The commission fields of a merchant's product (D-060, D-099). An account with "money" fills
 * them. For the rest the product keeps its commission, or takes the store's default at its first
 * approval, whatever the browser sends (docs/08-admin.md, part 6.1, D-509).
 */
trait PicksCommission
{
    public string $commission_type = '';

    public string $commission_value = '';

    /** Without "money" the page has no such fields, so nothing may send them. */
    public function updatingPicksCommission(string $property): void
    {
        if (in_array($property, ['commission_type', 'commission_value'], true)) {
            AdminCan::check('money');
        }
    }

    protected function fillCommission(Product $product): void
    {
        if ($product->commission_type && $product->commission_value !== null) {
            $this->commission_type = $product->commission_type->value;
            $this->commission_value = Commission::inputValue($product->commission_type, $product->commission_value);
        } else {
            [$this->commission_type, $this->commission_value] = Commission::defaults();
        }
    }

    /** Before the fields are checked: puts the saved commission back when this account may not pick one. */
    protected function guardCommission(Product $product): void
    {
        if (AdminCan::may('money')) {
            return;
        }
        $this->fillCommission($product->fresh() ?? $product);
        if ($this->commission_type === '') {
            throw ValidationException::withMessages(['commission_type' => __('admin.staff.no_commission')]);
        }
    }
}
