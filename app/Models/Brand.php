<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    // use SoftDeletes;

    protected $fillable = [
        'name', 'symbol', 'description','tage','location'
    ];
    public function products()
{
    return $this->hasMany(\App\Models\Product::class);
}

}
