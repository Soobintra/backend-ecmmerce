<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo};

class SupplyItem extends Model
{
    protected $fillable = [
        'supply_id',
        'product_id',
        'supply_quantity',
        'unit_price',
        'expire_date',
        'line_total',
    ];

    protected $casts = [
        'expire_date' => 'date',
        'unit_price'  => 'decimal:2',
        'line_total'  => 'decimal:2',
    ];

    public function supply(): BelongsTo
    {
        return $this->belongsTo(Supply::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

