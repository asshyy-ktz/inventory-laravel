<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'code', 'address_line1', 'address_line2', 'city', 'state',
        'postal_code', 'country', 'manager_id', 'is_active', 'capacity',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'capacity' => 'decimal:2',
    ];

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(WarehouseStock::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    /**
     * Sum of on-hand quantity across all products in this warehouse.
     */
    public function totalStock(): float
    {
        return (float) $this->stocks()->sum('quantity');
    }

    /**
     * Utilization as a percentage of capacity (0 when capacity is not set).
     */
    public function utilizationPercentage(): float
    {
        $capacity = (float) $this->capacity;

        if ($capacity <= 0) {
            return 0.0;
        }

        return round(min(100, ($this->totalStock() / $capacity) * 100), 2);
    }
}
