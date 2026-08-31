<div class="max-w-3xl mx-auto p-4 space-y-4">
    <div class="bg-white rounded-lg shadow p-5">
        <h2 class="text-lg font-semibold text-gray-800 mb-3">Product Quick Lookup</h2>

        <input
            type="text"
            wire:model.live.debounce.300ms="query"
            placeholder="Search by name, SKU or barcode…"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        />

        @if (strlen(trim($query)) >= 2)
            <ul class="mt-3 divide-y divide-gray-100 border rounded-md">
                @forelse ($this->results as $result)
                    <li>
                        <button type="button" wire:click="select({{ $result->id }})"
                            class="w-full text-left px-4 py-2 hover:bg-indigo-50 flex justify-between items-center {{ $selectedId === $result->id ? 'bg-indigo-50' : '' }}">
                            <span class="text-sm text-gray-800">{{ $result->name }}</span>
                            <span class="text-xs text-gray-400">{{ $result->sku }}</span>
                        </button>
                    </li>
                @empty
                    <li class="px-4 py-3 text-sm text-gray-400">No matching products.</li>
                @endforelse
            </ul>
        @endif
    </div>

    @if ($this->selected)
        @php($product = $this->selected)
        <div class="bg-white rounded-lg shadow p-5">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">{{ $product->name }}</h3>
                    <p class="text-sm text-gray-500">SKU: {{ $product->sku }} · Barcode: {{ $product->barcode_value ?? '—' }}</p>
                </div>
                <div class="text-right">
                    <p class="text-2xl font-bold text-gray-900">{{ number_format($product->totalStock(), 2) }}</p>
                    <p class="text-xs uppercase tracking-wide text-gray-400">Total on hand</p>
                    @if ($product->isBelowMinimum())
                        <span class="mt-1 inline-block px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-xs font-medium">
                            Reorder — below min ({{ number_format((float) $product->min_stock_level, 2) }})
                        </span>
                    @else
                        <span class="mt-1 inline-block px-2 py-0.5 rounded-full bg-green-100 text-green-700 text-xs font-medium">In stock</span>
                    @endif
                </div>
            </div>

            <h4 class="mt-5 text-sm font-medium text-gray-700">Stock by warehouse</h4>
            <div class="mt-2 overflow-x-auto">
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
                        @forelse ($product->warehouseStocks as $stock)
                            <tr class="border-b last:border-0">
                                <td class="py-2 pr-4 text-gray-800">{{ $stock->warehouse?->name ?? '—' }}</td>
                                <td class="py-2 px-4 text-right">{{ number_format((float) $stock->quantity, 2) }}</td>
                                <td class="py-2 px-4 text-right text-gray-500">{{ number_format((float) $stock->reserved_quantity, 2) }}</td>
                                <td class="py-2 pl-4 text-right font-medium">{{ number_format((float) $stock->available_quantity, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-3 text-center text-gray-400">No stock records.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <h4 class="mt-5 text-sm font-medium text-gray-700">Recent movements</h4>
            <ul class="mt-2 divide-y divide-gray-100">
                @forelse ($this->recentMovements as $movement)
                    <li class="py-2 flex items-center justify-between text-sm">
                        <div>
                            <span class="font-medium text-gray-800">{{ $movement->type->label() }}</span>
                            <span class="text-gray-400">· {{ $movement->warehouse?->name ?? '—' }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="{{ (float) $movement->quantity >= 0 ? 'text-emerald-600' : 'text-red-600' }} font-medium">
                                {{ (float) $movement->quantity >= 0 ? '+' : '' }}{{ number_format((float) $movement->quantity, 2) }}
                            </span>
                            <span class="text-xs text-gray-400">{{ $movement->created_at?->diffForHumans() }}</span>
                        </div>
                    </li>
                @empty
                    <li class="py-2 text-sm text-gray-400">No movements recorded.</li>
                @endforelse
            </ul>

            <div class="mt-4">
                <button type="button" wire:click="clearSelection" class="text-sm text-gray-500 hover:text-gray-700">Clear selection</button>
            </div>
        </div>
    @endif
</div>
