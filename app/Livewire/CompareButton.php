<?php

namespace App\Livewire;

use App\Services\CompareService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Compare toggle (roadmap 8.2): one product on or off the compare list. */
class CompareButton extends Component
{
    public int $productId;

    public bool $active = false;

    public function mount(int $productId, CompareService $compare): void
    {
        $this->productId = $productId;
        $this->active = $compare->contains($productId);
    }

    public function toggle(CompareService $compare): void
    {
        $result = $compare->toggle($this->productId);

        if ($result === 'full') {
            $this->dispatch('toast', message: __('store.compare_full'), type: 'error');

            return;
        }

        $this->active = $result === 'added';
        $this->dispatch('compare-updated');
    }

    public function render(): View
    {
        return view('livewire.compare-button');
    }
}
