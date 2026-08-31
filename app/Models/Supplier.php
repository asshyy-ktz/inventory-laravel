<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'code', 'contact_person', 'email', 'phone', 'address_line1',
        'address_line2', 'city', 'state', 'postal_code', 'country',
        'payment_terms_days', 'tax_id', 'rating', 'is_active',
    ];

    protected $casts = [
        'payment_terms_days' => 'integer',
        'rating' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
