<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LowStockAlerts extends BaseWidget
{
    protected static ?string $heading = 'Low Stock Alerts';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()->whereIn(
                    'id',
                    Product::all()->filter->isBelowMinimum()->pluck('id')
                )
            )
            ->columns([
                Tables\Columns\TextColumn::make('sku')->label('SKU'),
                Tables\Columns\TextColumn::make('name'),
                Tables\Columns\TextColumn::make('current_stock')
                    ->label('Current')
                    ->state(fn (Product $record): string => (string) $record->totalStock()),
                Tables\Columns\TextColumn::make('min_stock_level')->label('Minimum'),
            ])
            ->actions([
                Tables\Actions\Action::make('reorder')
                    ->icon('heroicon-o-shopping-cart')
                    ->color('warning')
                    ->action(fn (Product $record) => Notification::make()
                        ->title("Reorder queued for {$record->name}")
                        ->success()
                        ->send()),
            ]);
    }
}
