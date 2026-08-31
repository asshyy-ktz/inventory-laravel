<div class="max-w-2xl mx-auto p-4">
    <form wire:submit="submit" class="bg-white rounded-lg shadow p-6 space-y-5">
        <h2 class="text-lg font-semibold text-gray-800">Stock Transfer</h2>

        @if ($flash) <div class="rounded-md bg-green-50 text-green-700 text-sm px-3 py-2">{{ $flash }}</div> @endif
        @if ($error) <div class="rounded-md bg-red-50 text-red-700 text-sm px-3 py-2">{{ $error }}</div> @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">From warehouse</label>
                <select wire:model.live="from_warehouse_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select source…</option>
                    @foreach ($this->warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }} ({{ $warehouse->code }})</option>
                    @endforeach
                </select>
                @error('from_warehouse_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">To warehouse</label>
                <select wire:model.live="to_warehouse_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select destination…</option>
                    @foreach ($this->warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }} ({{ $warehouse->code }})</option>
                    @endforeach
                </select>
                @error('to_warehouse_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Product</label>
            <select wire:model.live="product_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Select a product…</option>
                @foreach ($this->products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>
                @endforeach
            </select>
            @error('product_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            @if ($product_id && $from_warehouse_id)
                <p class="mt-1 text-sm text-gray-500">Available at source: <span class="font-medium text-gray-800">{{ number_format($this->availableQuantity, 2) }}</span></p>
            @endif
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Quantity</label>
            <input type="number" step="0.001" min="0" wire:model.live="quantity" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
            @error('quantity') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Notes</label>
            <textarea wire:model="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
        </div>

        <div class="flex justify-end">
            <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50">
                <span wire:loading.remove wire:target="submit">Transfer stock</span>
                <span wire:loading wire:target="submit">Transferring…</span>
            </button>
        </div>
    </form>
</div>
