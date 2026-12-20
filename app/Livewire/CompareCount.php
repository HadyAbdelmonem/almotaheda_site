<?php

namespace App\Livewire;

use App\Services\CompareService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/** Header compare counter (roadmap 8.2). */
class CompareCount extends Component
{
    #[On('compare-updated')]
    public function refreshCount(): void
    {
        // Re-render with the fresh count.
    }

    public function render(): View
    {
        return view('livewire.compare-count', [
            'count' => count(app(CompareService::class)->ids()),
        ]);
    }
}
