<?php

namespace App\Filament\Resources;

use App\Enums\BarcodeType;
use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Catalog';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Details')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Forms\Set $set, ?string $state) => $set('slug', \Illuminate\Support\Str::slug((string) $state))),
                    Forms\Components\TextInput::make('sku')
                        ->label('SKU')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('slug')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\Textarea::make('description')
                        ->columnSpanFull(),
                    Forms\Components\Select::make('category_id')
                        ->relationship('category', 'name')
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('brand_id')
                        ->relationship('brand', 'name')
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('unit_of_measure_id')
                        ->relationship('unitOfMeasure', 'name')
                        ->searchable()
                        ->preload(),
                ]),
            Forms\Components\Section::make('Pricing')
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('cost_price')
                        ->numeric()
                        ->prefix('$'),
                    Forms\Components\TextInput::make('selling_price')
                        ->numeric()
                        ->prefix('$'),
                    Forms\Components\TextInput::make('weight')
                        ->numeric(),
                ]),
            Forms\Components\Section::make('Stock Levels')
                ->columns(4)
                ->schema([
                    Forms\Components\TextInput::make('min_stock_level')
                        ->numeric(),
                    Forms\Components\TextInput::make('max_stock_level')
                        ->numeric(),
                    Forms\Components\TextInput::make('reorder_quantity')
                        ->numeric(),
                    Forms\Components\TextInput::make('lead_time_days')
                        ->numeric(),
                ]),
            Forms\Components\Section::make('Flags')
                ->columns(2)
                ->schema([
                    Forms\Components\Toggle::make('is_active')
                        ->default(true),
                    Forms\Components\Toggle::make('has_batches'),
                ]),
            Forms\Components\Section::make('Barcode')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('barcode_type')
                        ->options(collect(BarcodeType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()),
                    Forms\Components\TextInput::make('barcode_value')
                        ->maxLength(255),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('brand.name')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('stock')
                    ->label('Stock')
                    ->badge()
                    ->state(fn (Product $record): string => (string) $record->totalStock())
                    ->color(function (Product $record): string {
                        $stock = $record->totalStock();
                        if ($stock <= (float) $record->min_stock_level) {
                            return 'danger';
                        }
                        if ($record->max_stock_level && $stock >= (float) $record->max_stock_level) {
                            return 'warning';
                        }
                        return 'success';
                    }),
                Tables\Columns\TextColumn::make('selling_price')
                    ->money('usd')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('brand')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\TernaryFilter::make('is_active'),
                Tables\Filters\TernaryFilter::make('below_minimum')
                    ->label('Below minimum')
                    ->placeholder('All products')
                    ->trueLabel('Below minimum')
                    ->falseLabel('At or above minimum')
                    ->queries(
                        true: fn ($query) => $query->whereIn('id', Product::all()->filter->isBelowMinimum()->pluck('id')),
                        false: fn ($query) => $query->whereNotIn('id', Product::all()->filter->isBelowMinimum()->pluck('id')),
                        blank: fn ($query) => $query,
                    ),
            ])
            ->headerActions([
                Tables\Actions\Action::make('import_export')
                    ->label('Import / Export')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->action(fn () => Notification::make()
                        ->title('Bulk import/export coming soon')
                        ->info()
                        ->send()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
