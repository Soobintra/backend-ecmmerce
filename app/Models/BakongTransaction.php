<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BakongTransaction extends Model
{
    protected $fillable = [
        'md5',
        'qr_string',
        'amount',
        'currency',
        'merchant_name',
        'merchant_city',
        'status',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'amount' => 'decimal:2',
    ];
}
