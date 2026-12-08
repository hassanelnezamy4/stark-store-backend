<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index()
    {
        return Product::with(['category', 'variants'])->get();
    }

    public function store(Request $request)
    {
        $slug = Str::slug($request->name, '-');
        if (empty($slug)) {
            $slug = 'product-' . time();
        }
        $original = $slug;
        $i = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $original . '-' . $i++;
        }

        $product = Product::create([
            'name' => $request->name,
            'slug' => $slug,
            'description' => $request->description ?? '',
            'image' => $request->image ?? null,
            'price' => $request->price,
            'old_price' => $request->old_price,
            'category_id' => $request->category_id,
        ]);

        if ($request->variants && is_array($request->variants)) {
            foreach ($request->variants as $v) {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'color' => $v['color'] ?? 'أسود',
                    'size' => $v['size'] ?? 'M',
                    'price' => $v['price'] ?? $request->price,
                    'stock' => $v['stock'] ?? 10,
                ]);
            }
        } else {
            ProductVariant::create([
                'product_id' => $product->id,
                'color' => $request->color ?? 'أسود',
                'size' => $request->size ?? 'M',
                'price' => $request->price,
                'stock' => $request->stock ?? 10,
            ]);
        }

        return response()->json($product->load(['category', 'variants']), 201);
    }

    // ===== تعديل المنتج =====
    public function update(Request $request, Product $product)
    {
        $data = [
            'name' => $request->name ?? $product->name,
            'description' => $request->description ?? $product->description,
            'image' => $request->image ?? $product->image,
            'price' => $request->price ?? $product->price,
            'old_price' => $request->old_price ?? $product->old_price,
            'category_id' => $request->category_id ?? $product->category_id,
        ];

        if ($request->name && $request->name !== $product->name) {
            $slug = Str::slug($request->name, '-');
            if (empty($slug)) $slug = 'product-' . time();
            $original = $slug;
            $i = 1;
            while (Product::where('slug', $slug)->where('id', '!=', $product->id)->exists()) {
                $slug = $original . '-' . $i++;
            }
            $data['slug'] = $slug;
        }

        $product->update($data);

        return response()->json($product->load(['category', 'variants']));
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return response()->json(['message' => 'deleted']);
    }

    // ===== Sub Product - إضافة =====
    public function addVariant(Request $request, int $id)
    {
        $request->validate([
            'color' => 'required|string',
            'size' => 'required|string',
            'price' => 'required|numeric',
            'stock' => 'required|integer|min:0',
        ]);

        $product = Product::findOrFail($id);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'color' => $request->color,
            'size' => $request->size,
            'price' => $request->price,
            'stock' => $request->stock,
        ]);

        return response()->json($variant, 201);
    }

    // ===== Sub Product - تعديل - جديد ✅ =====
    public function updateVariant(Request $request, int $productId, int $variantId)
    {
        $variant = ProductVariant::where('product_id', $productId)
            ->where('id', $variantId)
            ->firstOrFail();

        $variant->update([
            'color' => $request->color ?? $variant->color,
            'size' => $request->size ?? $variant->size,
            'price' => $request->price ?? $variant->price,
            'stock' => $request->stock ?? $variant->stock,
        ]);

        return response()->json($variant);
    }

    // ===== Sub Product - حذف =====
    public function deleteVariant(int $productId, int $variantId)
    {
        $variant = ProductVariant::where('product_id', $productId)
            ->where('id', $variantId)
            ->firstOrFail();

        $variant->delete();

        return response()->json(['message' => 'اتمسح ✅']);
    }
}
