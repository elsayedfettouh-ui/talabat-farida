<?php

namespace App\Livewire\Admin;

use App\Admin\Commission;
use App\Admin\ProductData;
use App\Admin\ProductReview;
use App\Admin\StaleState;
use App\Livewire\Admin\Concerns\AsksReason;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * The waiting edit next to the approved version, changes marked (docs/08-admin.md, part 2.6, D-100).
 * The commission stays as it is unless changed here (D-099).
 */
class RevisionReview extends Component
{
    use AsksReason;

    public Product $product;

    public string $commission_type = '';

    public string $commission_value = '';

    public bool $done = false;

    public function mount(): void
    {
        if ($this->product->commission_type && $this->product->commission_value !== null) {
            $this->commission_type = $this->product->commission_type->value;
            $this->commission_value = Commission::inputValue($this->product->commission_type, $this->product->commission_value);
        } else {
            [$this->commission_type, $this->commission_value] = Commission::defaults();
        }
    }

    public function approve()
    {
        $this->validate(Commission::rules($this->commission_type), [], [
            'commission_type' => __('admin.commission_type'),
            'commission_value' => __('admin.commission_value'),
        ]);
        $commission = Commission::fromInput($this->commission_type, $this->commission_value);

        return $this->run(fn ($revision) => ProductReview::approveRevision($revision, $commission), 'admin.revision.approved');
    }

    public function reject()
    {
        $reason = $this->validReason();

        return $this->run(fn ($revision) => ProductReview::rejectRevision($revision, $reason), 'admin.revision.rejected');
    }

    protected function reasonActions(): array
    {
        return ['reject'];
    }

    private function run(callable $action, string $done)
    {
        $revision = $this->product->pendingRevision()->first();
        try {
            if (! $revision) {
                throw new StaleState;
            }
            $action($revision);
        } catch (StaleState $e) {
            $this->addError('state', $e->getMessage());

            return null;
        }
        session()->flash('toast', __($done));

        return $this->redirect(route('admin.products.show', $this->product));
    }

    public function render(): View
    {
        $this->product->refresh();
        $revision = $this->product->pendingRevision()->with('merchantUser')->first();
        $current = ProductData::from($this->product);

        return view('livewire.admin.revision-review', [
            'revision' => $revision,
            'diff' => $revision ? ProductData::diff($current, $revision->data) : [],
            'imagesNow' => $current['images'],
            'imagesNew' => $revision->data['images'] ?? [],
        ]);
    }
}
