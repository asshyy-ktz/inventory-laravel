<?php

namespace App\Filament\Widgets;

use App\Models\Warehouse;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class WarehouseUtilization extends BaseWidget
{
    protected static ?string $heading = 'Warehouse Utilization';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(Warehouse::query())
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Code'),
                Tables\Columns\TextColumn::make('name'),
                Tables\Columns\TextColumn::make('capacity'),
                Tables\Columns\TextColumn::make('utilization')
                    ->label('Utilization')
                    ->badge()
                    ->state(fn (Warehouse $record): string => number_format($record->utilizationPercentage(), 1) . '%')
                    ->color(function (Warehouse $record): string {
                        $pct = $record->utilizationPercentage();
                        if ($pct >= 90) {
                            return 'danger';
                        }
                        if ($pct >= 70) {
                            return 'warning';
                        }
                        return 'success';
                    }),
            ]);
    }
}
