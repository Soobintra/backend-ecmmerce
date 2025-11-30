<?php

// app/Models/Batch.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    protected $fillable = [
        'product_id','batch_no','mfg_date','exp_date','qty',
        'location','notes','status_override',
    ];

    protected $casts = [
        'mfg_date' => 'date',
        'exp_date' => 'date',
        'qty'      => 'integer',
    ];

    public function product() {
        return $this->belongsTo(Product::class);
    }
}
