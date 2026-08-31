<div class="max-w-4xl mx-auto p-4">
    <div class="bg-white rounded-lg shadow p-6 space-y-5">
        <h2 class="text-lg font-semibold text-gray-800">Stock Count Sheet</h2>

        @if ($flash) <div class="rounded-md bg-green-50 text-green-700 text-sm px-3 py-2">{{ $flash }}</div> @endif
        @if ($error) <div class="rounded-md bg-red-50 text-red-700 text-sm px-3 py-2">{{ $error }}</div> @endif

        <div class="flex items-end gap-3">
            <div class="flex-1 max-w-md">
                <label class="block text-sm font-medium text-gray-700">Warehouse</label>
                <select wire:model="warehouse_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select a warehouse…</option>
                    @foreach ($this->warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }} ({{ $warehouse->code }})</option>
                    @endforeach
                </select>
            </div>
            <button type="button" wire:click="generate" wire:loading.attr="disabled" class="px-4 py-2 rounded-md bg-gray-100 text-gray-700 text-sm font-medium hover:bg-gray-200">
                Generate sheet
            </button>
        </div>

        @if (count($rows) > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b">
                            <th class="py-2 pr-3">Product</th>
                            <th class="py-2 px-3 text-right w-28">Expected</th>
                            <th class="py-2 px-3 text-right w-32">Actual count</th>
                            <th class="py-2 pl-3 text-right w-28">Variance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->variances as $i => $row)
                            <tr wire:key="count-{{ $i }}" class="border-b last:border-0">
                                <td class="py-2 pr-3">
                                    <div class="font-medium text-gray-800">{{ $row['product_name'] }}</div>
                                    <div class="text-xs text-gray-400">{{ $row['sku'] }}</div>
                                </td>
                                <td class="py-2 px-3 text-right">{{ number_format($row['expected'], 2) }}</td>
                                <td class="py-2 px-3">
                                    <input type="number" step="0.001" min="0" wire:model.live="rows.{{ $i }}.actual" class="block w-full rounded-md border-gray-300 shadow-sm text-sm text-right" />
                                </td>
                                <td class="py-2 pl-3 text-right font-medium {{ $row['variance'] > 0 ? 'text-emerald-600' : ($row['variance'] < 0 ? 'text-red-600' : 'text-gray-400') }}">
                                    {{ $row['variance'] > 0 ? '+' : '' }}{{ number_format($row['variance'], 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex justify-end">
                <button type="button" wire:click="generateAdjustments" wire:loading.attr="disabled" class="px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 disabled:opacity-50">
                    <span wire:loading.remove wire:target="generateAdjustments">Post adjustments</span>
                    <span wire:loading wire:target="generateAdjustments">Posting…</span>
                </button>
            </div>
        @endif
    </div>
</div>
