<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Product;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'image', 'parent_id', 'is_active'];

    // اللي تحتيه Sub Categories
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    // اللي فوقيه Parent Category
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    // منتجات الكاتيجوري ده
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
