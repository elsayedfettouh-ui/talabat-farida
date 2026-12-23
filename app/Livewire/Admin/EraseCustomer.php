<?php

namespace App\Livewire\Admin;

use App\Admin\EraseCustomer as Eraser;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/** The "remove personal data" button and its confirm box on a buyer's page (D-160, docs/09-security.md, part 7). */
class EraseCustomer extends Component
{
    use AdminScreen;

    public const NEEDS = 'primary';

    #[Locked]
    public int $customerId;

    public bool $asking = false;

    public function mount(Customer $customer): void
    {
        $this->customerId = $customer->id;
    }

    public function ask(): void
    {
        $this->resetErrorBag();
        $this->asking = true;
    }

    public function close(): void
    {
        $this->asking = false;
    }

    public function erase()
    {
        $customer = Customer::query()->find($this->customerId) ?? abort(404);
        try {
            Eraser::run($customer);
        } catch (RuntimeException $e) {
            $this->addError('erase', $e->getMessage());

            return;
        }

        session()->flash('toast', __('admin.customers.erase.done'));

        return $this->redirect(route('admin.customers'));
    }

    public function render(): View
    {
        return view('livewire.admin.erase-customer');
    }
}
