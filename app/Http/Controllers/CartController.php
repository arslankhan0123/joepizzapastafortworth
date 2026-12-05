<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Services\Cart;
use App\Support\Hours;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function show(): JsonResponse
    {
        return response()->json($this->cart->summary());
    }

    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'menu_item_id' => ['required', 'integer', Rule::exists('menu_items', 'id')->where('is_active', true)],
        ]);

        $item = MenuItem::with('category')->findOrFail($data['menu_item_id']);

        if (! Hours::categoryAvailable($item->category)) {
            return response()->json([
                'message' => $item->name . ': ' . Hours::unavailableReason($item->category) . '.',
            ], 422);
        }

        $this->cart->add($item->id);

        return response()->json($this->cart->summary());
    }

    public function update(Request $request, MenuItem $menuItem): JsonResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:' . Cart::MAX_QTY]]);
        $this->cart->set($menuItem->id, (int) $data['quantity']);

        return response()->json($this->cart->summary());
    }

    public function destroy(MenuItem $menuItem): JsonResponse
    {
        $this->cart->remove($menuItem->id);

        return response()->json($this->cart->summary());
    }

    public function preferences(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['nullable', Rule::in(['pickup', 'delivery'])],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $this->cart->preferences($data['mode'] ?? null, $data['address'] ?? null);

        return response()->json($this->cart->summary());
    }
}
