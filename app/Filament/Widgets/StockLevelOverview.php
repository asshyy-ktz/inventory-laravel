<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StockLevelOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $products = Product::all();

        $totalValue = $products->sum(fn (Product $p) => (float) $p->cost_price * $p->totalStock());
        $belowMinimum = $products->filter->isBelowMinimum()->count();

        return [
            Stat::make('Total Products', $products->count())
                ->icon('heroicon-o-cube'),
            Stat::make('Total Stock Value', '$' . number_format($totalValue, 2))
                ->icon('heroicon-o-banknotes')
                ->color('success'),
            Stat::make('Below Minimum', $belowMinimum)
                ->icon('heroicon-o-exclamation-triangle')
                ->color($belowMinimum > 0 ? 'danger' : 'success'),
        ];
    }
}
