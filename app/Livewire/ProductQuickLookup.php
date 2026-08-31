<?php

namespace App\Livewire;

use App\Models\Product;
use App\Models\StockMovement;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ProductQuickLookup extends Component
{
    public string $query = '';

    public ?int $selectedId = null;

    #[Computed]
    public function results()
    {
        $term = trim($this->query);

        if (mb_strlen($term) < 2) {
            return collect();
        }

        return Product::query()
            ->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('barcode_value', 'like', "%{$term}%");
            })
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name', 'sku', 'barcode_value']);
    }

    public function select(int $id): void
    {
        $this->selectedId = $id;
    }

    public function clearSelection(): void
    {
        $this->selectedId = null;
    }

    #[Computed]
    public function selected(): ?Product
    {
        if (! $this->selectedId) {
            return null;
        }

        return Product::query()
            ->with(['warehouseStocks.warehouse'])
            ->find($this->selectedId);
    }

    #[Computed]
    public function recentMovements()
    {
        if (! $this->selectedId) {
            return collect();
        }

        return StockMovement::query()
            ->where('product_id', $this->selectedId)
            ->with('warehouse')
            ->latest()
            ->limit(10)
            ->get();
    }

    public function render()
    {
        return view('livewire.product-quick-lookup');
    }
}
