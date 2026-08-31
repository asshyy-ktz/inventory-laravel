<div class="max-w-5xl mx-auto p-4">
    <div class="bg-white rounded-lg shadow p-6 space-y-5">
        <h2 class="text-lg font-semibold text-gray-800">Receive Goods</h2>

        @if ($flash) <div class="rounded-md bg-green-50 text-green-700 text-sm px-3 py-2">{{ $flash }}</div> @endif
        @if ($error) <div class="rounded-md bg-red-50 text-red-700 text-sm px-3 py-2">{{ $error }}</div> @endif

        <div class="max-w-md">
            <label class="block text-sm font-medium text-gray-700">Purchase order</label>
            <select wire:model.live="purchase_order_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Select a pending PO…</option>
                @foreach ($this->pendingOrders as $order)
                    <option value="{{ $order->id }}">{{ $order->po_number }} — {{ $order->supplier?->name }} ({{ $order->status->label() }})</option>
                @endforeach
            </select>
            @error('purchase_order_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        @if (count($items) > 0)
            <form wire:submit="confirm" class="space-y-4">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b">
                                <th class="py-2 pr-3">Product</th>
                                <th class="py-2 px-3 text-right w-24">Expected</th>
                                <th class="py-2 px-3 text-right w-28">Received</th>
                                <th class="py-2 px-3 w-40">Batch #</th>
                                <th class="py-2 px-3 w-40">Expiry</th>
                                <th class="py-2 pl-3">Discrepancy note</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $i => $item)
                                <tr wire:key="recv-{{ $i }}" class="border-b last:border-0 align-top">
                                    <td class="py-2 pr-3">
                                        <div class="font-medium text-gray-800">{{ $item['product_name'] }}</div>
                                        <div class="text-xs text-gray-400">{{ $item['sku'] }}</div>
                                    </td>
                                    <td class="py-2 px-3 text-right">{{ number_format($item['expected'], 2) }}</td>
                                    <td class="py-2 px-3">
                                        <input type="number" step="0.001" min="0" wire:model.live="items.{{ $i }}.received" class="block w-full rounded-md border-gray-300 shadow-sm text-sm text-right" />
                                        @error("items.{$i}.received") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </td>
                                    <td class="py-2 px-3">
                                        @if ($item['has_batches'])
                                            <input type="text" wire:model="items.{{ $i }}.batch_number" placeholder="Batch #" class="block w-full rounded-md border-gray-300 shadow-sm text-sm" />
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2 px-3">
                                        @if ($item['has_batches'])
                                            <input type="date" wire:model="items.{{ $i }}.expiry_date" class="block w-full rounded-md border-gray-300 shadow-sm text-sm" />
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2 pl-3">
                                        <input type="text" wire:model="items.{{ $i }}.discrepancy_note"
                                            placeholder="{{ (float) $item['received'] != (float) $item['expected'] ? 'Explain difference…' : 'Optional' }}"
                                            class="block w-full rounded-md border-gray-300 shadow-sm text-sm {{ (float) $item['received'] != (float) $item['expected'] ? 'border-amber-400' : '' }}" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end">
                    <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50">
                        <span wire:loading.remove wire:target="confirm">Confirm receipt</span>
                        <span wire:loading wire:target="confirm">Confirming…</span>
                    </button>
                </div>
            </form>
        @elseif ($purchase_order_id)
            <p class="text-sm text-gray-400">No outstanding items on this order.</p>
        @endif
    </div>
</div>
