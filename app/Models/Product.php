<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
class Product extends Model
{
        protected $fillable = [
            'category_id',
            'brand_id',
            'name',
            'size',
            'type',
            'color',
            'tage',
            'price',
            'active',
            'image',
            'description',
        ];

    protected $casts = [
        'active' => 'boolean',
        'price'  => 'decimal:2',
    ];

   public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }
    public function promotions()
    {
        return $this->hasMany(Promotion::class);
    }
    public function supplyItems() { return $this->hasMany(SupplyItem::class); }
    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }
      protected $appends = ['image_url']; // 👈 Add this line

    public function getImageUrlAttribute()
    {
        if ($this->image && str_starts_with($this->image, '/storage')) {
            return asset($this->image); // e.g., http://localhost:8000/storage/uploads/products/...
        }

        return $this->image
            ? Storage::url($this->image)
            : asset('storage/default-product.png');
    }
}
