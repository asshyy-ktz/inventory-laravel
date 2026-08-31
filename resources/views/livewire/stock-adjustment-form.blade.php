<div class="max-w-2xl mx-auto p-4">
    <form wire:submit="submit" class="bg-white rounded-lg shadow p-6 space-y-5">
        <h2 class="text-lg font-semibold text-gray-800">Stock Adjustment</h2>

        @if ($flash) <div class="rounded-md bg-green-50 text-green-700 text-sm px-3 py-2">{{ $flash }}</div> @endif
        @if ($error) <div class="rounded-md bg-red-50 text-red-700 text-sm px-3 py-2">{{ $error }}</div> @endif

        <div>
            <label class="block text-sm font-medium text-gray-700">Product</label>
            <select wire:model.live="product_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Select a product…</option>
                @foreach ($this->products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>
                @endforeach
            </select>
            @error('product_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Warehouse</label>
            <select wire:model.live="warehouse_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Select a warehouse…</option>
                @foreach ($this->warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }} ({{ $warehouse->code }})</option>
                @endforeach
            </select>
            @error('warehouse_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Direction</label>
                <div class="mt-1 inline-flex rounded-md shadow-sm">
                    <button type="button" wire:click="$set('direction', 'increase')"
                        class="px-4 py-2 text-sm font-medium rounded-l-md border {{ $direction === 'increase' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-700 border-gray-300' }}">
                        + Increase
                    </button>
                    <button type="button" wire:click="$set('direction', 'decrease')"
                        class="px-4 py-2 text-sm font-medium rounded-r-md border -ml-px {{ $direction === 'decrease' ? 'bg-red-600 text-white border-red-600' : 'bg-white text-gray-700 border-gray-300' }}">
                        − Decrease
                    </button>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Quantity</label>
                <input type="number" step="0.001" min="0" wire:model.live="quantity"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                @error('quantity') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Reason</label>
            <select wire:model="reason" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Select a reason…</option>
                @foreach ($reasons as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                @endforeach
            </select>
            @error('reason') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Notes</label>
            <textarea wire:model="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
        </div>

        <div class="rounded-md bg-gray-50 border border-gray-200 p-4 text-sm">
            <div class="flex justify-between"><span class="text-gray-500">Current stock</span><span class="font-medium">{{ number_format($this->currentStock, 2) }}</span></div>
            <div class="flex justify-between mt-1"><span class="text-gray-500">Projected stock</span>
                <span class="font-semibold {{ $this->projectedStock < 0 ? 'text-red-600' : 'text-gray-900' }}">{{ number_format($this->projectedStock, 2) }}</span>
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <button type="button" wire:click="preview" class="px-4 py-2 rounded-md bg-gray-100 text-gray-700 text-sm font-medium hover:bg-gray-200">Preview</button>
            <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50">
                <span wire:loading.remove wire:target="submit">Record adjustment</span>
                <span wire:loading wire:target="submit">Saving…</span>
            </button>
        </div>
    </form>
</div>
