<?php

namespace App\Models;

use App\Enums\BarcodeType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'sku', 'description', 'category_id', 'brand_id',
        'unit_of_measure_id', 'cost_price', 'selling_price', 'weight', 'dimensions',
        'min_stock_level', 'max_stock_level', 'reorder_quantity', 'lead_time_days',
        'is_active', 'has_batches', 'barcode_type', 'barcode_value',
    ];

    protected $casts = [
        'dimensions' => 'array',
        'cost_price' => 'decimal:4',
        'selling_price' => 'decimal:4',
        'weight' => 'decimal:3',
        'min_stock_level' => 'decimal:3',
        'max_stock_level' => 'decimal:3',
        'reorder_quantity' => 'decimal:3',
        'lead_time_days' => 'integer',
        'is_active' => 'boolean',
        'has_batches' => 'boolean',
        'barcode_type' => BarcodeType::class,
    ];

    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name);
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function unitOfMeasure(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class);
    }

    public function warehouseStocks(): HasMany
    {
        return $this->hasMany(WarehouseStock::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function barcodes(): HasMany
    {
        return $this->hasMany(Barcode::class);
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /**
     * Total on-hand quantity across all warehouses.
     */
    public function totalStock(): float
    {
        return (float) $this->warehouseStocks()->sum('quantity');
    }

    /**
     * Total available (on-hand minus reserved) across all warehouses.
     */
    public function totalAvailable(): float
    {
        return (float) $this->warehouseStocks()->sum('available_quantity');
    }

    public function isBelowMinimum(): bool
    {
        return $this->totalStock() < (float) $this->min_stock_level;
    }
}
