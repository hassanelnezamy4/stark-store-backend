<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Inquiry;

class InquiryController extends Controller
{
    // الزبون يبعت استفسار / شكوى
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'phone' => 'required|string',
            'message' => 'required|string',
            'type' => 'nullable|string',
        ]);

        $inquiry = Inquiry::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'message' => $request->message,
            'type' => $request->type ?? 'استفسار',
            'user_id' => auth('sanctum')->id(),
        ]);

        return response()->json($inquiry, 201);
    }

    // الادمن يشوف كل الشكاوي
    public function index()
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['message' => 'للادمن بس'], 403);
        }
        return Inquiry::latest()->get();
    }

    // العميل يشوف رسايله ورد الادمن عليها
    public function myInquiries()
    {
        $user = auth()->user();
        return Inquiry::where(function ($q) use ($user) {
            $q->where('user_id', $user->id);
            if (!empty($user->phone)) {
                $q->orWhere('phone', $user->phone);
            }
        })->latest()->get();
    }

    // الادمن يرد
    public function reply(Request $request, $id)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['message' => 'للادمن بس'], 403);
        }
        $request->validate(['reply' => 'required|string']);
        $inquiry = Inquiry::findOrFail($id);
        $inquiry->update(['reply' => $request->reply]);
        return response()->json($inquiry);
    }

    // الادمن يمسح
    public function destroy($id)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['message' => 'للادمن بس'], 403);
        }
        Inquiry::findOrFail($id)->delete();
        return response()->json(['message' => 'اتمسحت']);
    }
}
