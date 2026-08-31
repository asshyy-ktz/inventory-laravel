<div class="max-w-3xl mx-auto p-4 space-y-6">
    <div class="bg-white rounded-lg shadow p-5">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Barcode Scanner</h2>

        {{-- Camera hook: a JS barcode library binds to this element and calls
             @this.scanned(value) when a code is decoded. --}}
        <div
            wire:ignore
            data-barcode-scanner
            data-target="scanned"
            class="mb-4 h-40 rounded-md border-2 border-dashed border-gray-300 bg-gray-50 flex items-center justify-center text-sm text-gray-400"
        >
            Camera preview area
        </div>

        <div class="flex gap-2">
            <input
                type="text"
                wire:model="barcode"
                wire:keydown.enter="scan"
                placeholder="Enter or scan barcode…"
                class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            />
            <button
                type="button"
                wire:click="scan"
                wire:loading.attr="disabled"
                class="inline-flex items-center px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="scan">Scan</span>
                <span wire:loading wire:target="scan">Scanning…</span>
            </button>
        </div>

        @error('barcode') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
        @if ($error) <p class="mt-2 text-sm text-red-600">{{ $error }}</p> @endif
    </div>

    @if ($product)
        <div class="bg-white rounded-lg shadow p-5">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">{{ $product['name'] }}</h3>
                    <p class="text-sm text-gray-500">SKU: {{ $product['sku'] }} · Barcode: {{ $product['barcode_value'] }}</p>
                </div>
                <div class="text-right">
                    <p class="text-2xl font-bold text-gray-900">{{ number_format($product['total_stock'], 2) }}</p>
                    <p class="text-xs uppercase tracking-wide text-gray-400">Total on hand</p>
                    @if ($product['below_minimum'])
                        <span class="mt-1 inline-block px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-xs font-medium">Below minimum</span>
                    @endif
                </div>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b">
                            <th class="py-2 pr-4">Warehouse</th>
                            <th class="py-2 px-4 text-right">On hand</th>
                            <th class="py-2 px-4 text-right">Reserved</th>
                            <th class="py-2 pl-4 text-right">Available</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($product['stocks'] as $stock)
                            <tr class="border-b last:border-0">
                                <td class="py-2 pr-4 text-gray-800">{{ $stock['warehouse'] }}</td>
                                <td class="py-2 px-4 text-right">{{ number_format($stock['quantity'], 2) }}</td>
                                <td class="py-2 px-4 text-right text-gray-500">{{ number_format($stock['reserved'], 2) }}</td>
                                <td class="py-2 pl-4 text-right font-medium">{{ number_format($stock['available'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-3 text-center text-gray-400">No stock records.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-5 flex flex-wrap gap-2">
                <button wire:click="adjustStock" class="px-3 py-1.5 rounded-md bg-amber-500 text-white text-sm font-medium hover:bg-amber-600">Adjust stock</button>
                <button wire:click="viewDetails" class="px-3 py-1.5 rounded-md bg-gray-100 text-gray-700 text-sm font-medium hover:bg-gray-200">View details</button>
                <button wire:click="addToPo" class="px-3 py-1.5 rounded-md bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700">Add to PO</button>
            </div>
        </div>
    @endif
</div>
