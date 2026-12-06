<?php

namespace App\Models;

use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;

    protected $table = 'product';

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'brand',
        'small_description',
        'original_price',
        'selling_price',
        'quantity',
        'trending',
        'status',
        'meta_title',
        'meta_keyword',
        // Surya Water Can extensions (added via migration):
        'unit',
        'capacity_litres',
        'low_stock_threshold',
    ];

    protected $casts = [
        'original_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'quantity' => 'integer',
        'capacity_litres' => 'decimal:2',
        'low_stock_threshold' => 'integer',
        'status' => 'integer',
        'trending' => 'integer',
    ];

    // -----------------------------------------------------------Category Function---------------------------------------------------
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    // -----------------------------------------------------------ProductImage Function---------------------------------------------------
    public function productImages()
    {
        return $this->hasMany(ProductImage::class, 'product_id', 'id');
    }

    public function isVisible(): bool
    {
        return (int) $this->status === 0;
    }

    public function isLowStock(): bool
    {
        $threshold = $this->low_stock_threshold ?? 5;
        return (int) $this->quantity <= $threshold;
    }
}
