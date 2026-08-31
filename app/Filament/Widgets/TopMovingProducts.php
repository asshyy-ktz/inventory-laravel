<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TopMovingProducts extends BaseWidget
{
    protected static ?string $heading = 'Top Moving Products (Last 30 Days)';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->withSum(
                        ['stockMovements as movement_total' => fn ($q) => $q->where('created_at', '>=', now()->subDays(30))],
                        'quantity'
                    )
                    ->orderByDesc('movement_total')
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('sku')->label('SKU'),
                Tables\Columns\TextColumn::make('name'),
                Tables\Columns\TextColumn::make('movement_total')
                    ->label('Units Moved')
                    ->badge()
                    ->color('info')
                    ->default(0),
            ]);
    }
}
