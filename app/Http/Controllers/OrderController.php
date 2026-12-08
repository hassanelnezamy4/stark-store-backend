<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'phone' => 'required|string',
            'address' => 'required|string',
            'items' => 'required|array',
            'items.*.id' => 'required',
            'items.*.price' => 'required|numeric',
            'items.*.quantity' => 'nullable|integer|min:1',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $total = 0;

            // 1. اتأكد ان المخزون موجود قبل ما نعمل الطلب
            foreach ($validated['items'] as $item) {
                $qty = $item['quantity'] ?? 1;
                $variant = ProductVariant::findOrFail($item['id']);

                if ($variant->stock < $qty) {
                    throw new \Exception('المنتج ' . ($variant->product->name ?? '') . ' المتاح منه بس: ' . $variant->stock);
                }

                $total += (float) $item['price'] * $qty;
            }

            // 2. اعمل الطلب
            $order = Order::create([
                'user_id' => $request->user() ? $request->user()->id : null,
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'items' => $validated['items'],
                'total' => $total,
                'status' => 'pending',
            ]);

            // 3. نقص المخزون بالكمية
            foreach ($validated['items'] as $item) {
                $qty = $item['quantity'] ?? 1;
                $variant = ProductVariant::findOrFail($item['id']);
                $variant->decrement('stock', $qty);
            }

            return response()->json([
                'message' => 'تم استلام طلبك بنجاح',
                'order' => $order,
            ], 201);
        });
    }

    // ===== طلباتي - يجيب الجديد والقديم =====
    public function myOrders(Request $request)
    {
        $user = $request->user();

        return response()->json(
            Order::where('user_id', $user->id)
                ->orWhere(function($q) use ($user) {
                    $q->whereNull('user_id')
                      ->where('name', $user->name);
                })
                ->latest()
                ->get()
        );
    }

    public function index()
    {
        if ($this->userIsNotAdmin()) {
            return response()->json(['message' => 'دي للادمن بس'], 403);
        }
        return response()->json(Order::latest()->get());
    }

    public function updateStatus(Request $request, Order $order)
    {
        if ($this->userIsNotAdmin()) {
            return response()->json(['message' => 'دي للادمن بس'], 403);
        }

        $request->validate([
            'status' => 'required|in:pending,delivered,cancelled',
        ]);

        return DB::transaction(function () use ($request, $order) {
            $oldStatus = $order->status;
            $newStatus = $request->status;

            // لو لغينا طلب كان pending، رجع المخزون بالكمية
            if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
                foreach ($order->items as $item) {
                    $qty = $item['quantity'] ?? 1;
                    $variant = ProductVariant::find($item['id']);
                    if ($variant) {
                        $variant->increment('stock', $qty);
                    }
                }
            }

            // لو رجعنا طلب ملغي لـ pending تاني، انقص المخزون تاني بالكمية
            if ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
                foreach ($order->items as $item) {
                    $qty = $item['quantity'] ?? 1;
                    $variant = ProductVariant::find($item['id']);
                    if ($variant) {
                        $variant->decrement('stock', $qty);
                    }
                }
            }

            $order->update(['status' => $newStatus]);

            return response()->json([
                'message' => 'تم تحديث حالة الطلب',
                'order' => $order,
            ]);
        });
    }

    // ===== CRUD - تعديل الطلب كله - جديد =====
    public function update(Request $request, Order $order)
    {
        if ($this->userIsNotAdmin()) {
            return response()->json(['message' => 'دي للادمن بس'], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string',
            'phone' => 'sometimes|required|string',
            'address' => 'sometimes|required|string',
            'status' => 'sometimes|required|in:pending,delivered,cancelled',
        ]);

        return DB::transaction(function () use ($validated, $order) {
            $oldStatus = $order->status;
            $newStatus = $validated['status'] ?? $oldStatus;

            // نفس منطق المخزون بتاع updateStatus
            if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
                foreach ($order->items as $item) {
                    $qty = $item['quantity'] ?? 1;
                    $variant = ProductVariant::find($item['id']);
                    if ($variant) $variant->increment('stock', $qty);
                }
            }
            if ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
                foreach ($order->items as $item) {
                    $qty = $item['quantity'] ?? 1;
                    $variant = ProductVariant::find($item['id']);
                    if ($variant) $variant->decrement('stock', $qty);
                }
            }

            $order->update($validated);

            return response()->json([
                'message' => 'الطلب اتعدل ✅',
                'order' => $order,
            ]);
        });
    }

    // ===== CRUD - حذف الطلب - جديد =====
    public function destroy(Order $order)
    {
        if ($this->userIsNotAdmin()) {
            return response()->json(['message' => 'دي للادمن بس'], 403);
        }

        return DB::transaction(function () use ($order) {
            // لو الطلب مش ملغي، رجع المخزون قبل الحذف
            if ($order->status !== 'cancelled') {
                foreach ($order->items as $item) {
                    $qty = $item['quantity'] ?? 1;
                    $variant = ProductVariant::find($item['id']);
                    if ($variant) $variant->increment('stock', $qty);
                }
            }

            $order->delete();

            return response()->json(['message' => 'الطلب اتمسح ✅']);
        });
    }

    private function userIsNotAdmin()
    {
        $user = auth()->user();
        return !$user || $user->role !== 'admin';
    }
}
