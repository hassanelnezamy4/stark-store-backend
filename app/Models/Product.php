<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['category_id', 'name', 'slug', 'description', 'image', 'price', 'old_price', 'is_active'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // الـ Sub Products بتوعه
    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }
}
