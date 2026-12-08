<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        return Category::all();
    }

    public function store(Request $request)
    {
        $slug = Str::slug($request->name, '-');
        if (empty($slug)) {
            $slug = 'cat-' . time();
        }
        $original = $slug;
        $i = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $original . '-' . $i++;
        }

        $category = Category::create([
            'name' => $request->name,
            'slug' => $slug,
            'parent_id' => $request->parent_id,
        ]);

        return response()->json($category, 201);
    }

    // ✅ دي اللي كانت ناقصة - تعديل التصنيف + نقل الـ parent
    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:categories,id',
        ]);

        // منع إن التصنيف يبقى أب لنفسه
        if ($request->parent_id && (int)$request->parent_id === (int)$category->id) {
            return response()->json(['message' => 'مينفعش التصنيف يبقى أب لنفسه'], 422);
        }

        // منع الحلقة المفرغة: مينفعش تنقل أب جوة ابنه
        if ($request->parent_id) {
            $parent = Category::find($request->parent_id);
            while ($parent) {
                if ((int)$parent->id === (int)$category->id) {
                    return response()->json(['message' => 'مينفعش تنقل التصنيف جوة ابنه'], 422);
                }
                $parent = $parent->parent_id ? Category::find($parent->parent_id) : null;
            }
        }

        // لو الاسم اتغير، حدّث الـ slug
        $data = ['name' => $request->name, 'parent_id' => $request->parent_id];

        if ($request->name !== $category->name) {
            $slug = Str::slug($request->name, '-');
            if (empty($slug)) $slug = 'cat-' . time();
            $original = $slug;
            $i = 1;
            while (Category::where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
                $slug = $original . '-' . $i++;
            }
            $data['slug'] = $slug;
        }

        $category->update($data);

        return response()->json($category);
    }

    public function destroy(Category $category)
    {
        $category->delete();
        return response()->json(['message' => 'deleted']);
    }
}
