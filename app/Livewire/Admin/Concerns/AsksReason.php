<?php

namespace App\Livewire\Admin\Concerns;

/**
 * Reject and suspend buttons first open a reason box (docs/08-admin.md, part 2.3).
 * The reason is 5 to 500 characters and the merchant sees it (D-056).
 */
trait AsksReason
{
    public ?string $asking = null;

    public string $reason = '';

    public function ask(string $action): void
    {
        $this->asking = in_array($action, $this->reasonActions(), true) ? $action : null;
        $this->reason = '';
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        $this->asking = null;
        $this->reason = '';
    }

    protected function validReason(): string
    {
        $this->reason = trim($this->reason);
        $this->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [], ['reason' => __('admin.reason')]);

        return $this->reason;
    }

    /** @return list<string> */
    abstract protected function reasonActions(): array;
}
