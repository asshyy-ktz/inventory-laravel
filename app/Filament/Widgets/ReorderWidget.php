<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class ReorderWidget extends BaseWidget
{
    protected static ?string $heading = 'Suggested Reorders';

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
                Tables\Columns\TextColumn::make('reorder_quantity')
                    ->label('Suggested Qty')
                    ->badge()
                    ->color('warning'),
                Tables\Columns\TextColumn::make('lead_time_days')
                    ->label('Lead Time (days)'),
            ])
            ->actions([
                Tables\Actions\Action::make('create_po')
                    ->label('Create PO')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->action(fn (Product $record) => Notification::make()
                        ->title("Draft PO created for {$record->name}")
                        ->success()
                        ->send()),
            ]);
    }
}
