<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\BarcodeService;
use Livewire\Attributes\Validate;
use Livewire\Component;

class BarcodeScanner extends Component
{
    #[Validate('required|string|max:255')]
    public string $barcode = '';

    /** @var array<string, mixed>|null */
    public ?array $product = null;

    public ?string $error = null;

    public function scan(): void
    {
        $this->validate();
        $this->error = null;
        $this->product = null;

        $found = $this->resolveProduct($this->barcode);

        if ($found === null) {
            $this->error = "No product found for barcode \"{$this->barcode}\".";

            return;
        }

        $this->product = $this->presentProduct($found);
    }

    /**
     * Called from the JS camera library via $wire when a barcode is decoded.
     */
    public function scanned(string $value): void
    {
        $this->barcode = $value;
        $this->scan();
    }

    protected function resolveProduct(string $value): ?Product
    {
        if (class_exists(BarcodeService::class)) {
            /** @var BarcodeService $service */
            $service = app(BarcodeService::class);

            if (method_exists($service, 'lookup')) {
                return $service->lookup($value);
            }
        }

        // Fallback lookup when the service is unavailable.
        return Product::query()
            ->where('barcode_value', $value)
            ->orWhere('sku', $value)
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentProduct(Product $product): array
    {
        $product->loadMissing('warehouseStocks.warehouse');

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'barcode_value' => $product->barcode_value,
            'total_stock' => $product->totalStock(),
            'below_minimum' => $product->isBelowMinimum(),
            'stocks' => $product->warehouseStocks->map(fn ($stock) => [
                'warehouse' => $stock->warehouse?->name ?? '—',
                'quantity' => (float) $stock->quantity,
                'reserved' => (float) $stock->reserved_quantity,
                'available' => (float) $stock->available_quantity,
            ])->all(),
        ];
    }

    public function adjustStock(): void
    {
        if ($this->product) {
            $this->dispatch('open-stock-adjustment', productId: $this->product['id']);
        }
    }

    public function viewDetails(): void
    {
        if ($this->product) {
            $this->dispatch('view-product', productId: $this->product['id']);
        }
    }

    public function addToPo(): void
    {
        if ($this->product) {
            $this->dispatch('add-to-purchase-order', productId: $this->product['id']);
        }
    }

    public function render()
    {
        return view('livewire.barcode-scanner');
    }
}
