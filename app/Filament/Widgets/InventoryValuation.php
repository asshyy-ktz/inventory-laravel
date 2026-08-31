<?php

namespace App\Filament\Widgets;

use App\Models\Warehouse;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InventoryValuation extends BaseWidget
{
    protected static ?string $heading = 'Inventory Valuation by Warehouse';

    protected function getStats(): array
    {
        return Warehouse::with('stocks.product')->get()->map(function (Warehouse $warehouse) {
            $value = $warehouse->stocks->sum(
                fn ($stock) => (float) $stock->quantity * (float) ($stock->product->cost_price ?? 0)
            );

            return Stat::make($warehouse->name, '$' . number_format($value, 2))
                ->icon('heroicon-o-building-office-2');
        })->all();
    }
}
