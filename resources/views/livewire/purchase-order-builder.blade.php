<div class="max-w-4xl mx-auto p-4">
    <form wire:submit="submit" class="bg-white rounded-lg shadow p-6 space-y-6">
        <h2 class="text-lg font-semibold text-gray-800">Purchase Order Builder</h2>

        @if ($flash) <div class="rounded-md bg-green-50 text-green-700 text-sm px-3 py-2">{{ $flash }}</div> @endif
        @if ($error) <div class="rounded-md bg-red-50 text-red-700 text-sm px-3 py-2">{{ $error }}</div> @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-1">
                <label class="block text-sm font-medium text-gray-700">Supplier</label>
                <select wire:model="supplier_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select…</option>
                    @foreach ($this->suppliers as $supplier)
                        <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                    @endforeach
                </select>
                @error('supplier_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-1">
                <label class="block text-sm font-medium text-gray-700">Warehouse</label>
                <select wire:model="warehouse_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select…</option>
                    @foreach ($this->warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                    @endforeach
                </select>
                @error('warehouse_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-1">
                <label class="block text-sm font-medium text-gray-700">Tax rate (%)</label>
                <input type="number" step="0.01" min="0" wire:model.live="tax_rate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-medium text-gray-700">Line items</h3>
                <button type="button" wire:click="addLine" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">+ Add line</button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b">
                            <th class="py-2 pr-3">Product</th>
                            <th class="py-2 px-3 w-28 text-right">Qty</th>
                            <th class="py-2 px-3 w-32 text-right">Unit cost</th>
                            <th class="py-2 px-3 w-32 text-right">Line total</th>
                            <th class="py-2 pl-3 w-10"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lines as $i => $line)
                            <tr wire:key="line-{{ $i }}" class="border-b last:border-0 align-top">
                                <td class="py-2 pr-3">
                                    <select wire:model.live="lines.{{ $i }}.product_id" class="block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                        <option value="">Select product…</option>
                                        @foreach ($this->products as $product)
                                            <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>
                                        @endforeach
                                    </select>
                                    @error("lines.{$i}.product_id") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </td>
                                <td class="py-2 px-3">
                                    <input type="number" step="0.001" min="0" wire:model.live="lines.{{ $i }}.quantity" class="block w-full rounded-md border-gray-300 shadow-sm text-sm text-right" />
                                </td>
                                <td class="py-2 px-3">
                                    <input type="number" step="0.0001" min="0" wire:model.live="lines.{{ $i }}.unit_cost" class="block w-full rounded-md border-gray-300 shadow-sm text-sm text-right" />
                                </td>
                                <td class="py-2 px-3 text-right font-medium">
                                    {{ number_format((float) ($line['quantity'] ?? 0) * (float) ($line['unit_cost'] ?? 0), 2) }}
                                </td>
                                <td class="py-2 pl-3 text-right">
                                    <button type="button" wire:click="removeLine({{ $i }})" class="text-red-500 hover:text-red-700">&times;</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @error('lines') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-col items-end gap-1 text-sm">
            <div class="flex justify-between w-56"><span class="text-gray-500">Subtotal</span><span class="font-medium">{{ number_format($this->subtotal, 2) }}</span></div>
            <div class="flex justify-between w-56"><span class="text-gray-500">Tax</span><span class="font-medium">{{ number_format($this->taxAmount, 2) }}</span></div>
            <div class="flex justify-between w-56 text-base border-t pt-1"><span class="font-semibold text-gray-700">Total</span><span class="font-bold text-gray-900">{{ number_format($this->total, 2) }}</span></div>
        </div>

        <div class="flex justify-end">
            <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50">
                <span wire:loading.remove wire:target="submit">Submit for approval</span>
                <span wire:loading wire:target="submit">Submitting…</span>
            </button>
        </div>
    </form>
</div>
