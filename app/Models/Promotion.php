<?php

// app/Models/Promotion.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $fillable = [
        'product_id',
        'title',
        'description',
        'discount',
        'valid_until',
        'active',
        'slage'
    ];

    protected $casts = [
        'valid_until' => 'date',
        'active' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
