<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Cart;
use App\Support\Hours;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function create(): View|RedirectResponse
    {
        $summary = $this->cart->summary();

        if ($summary['count'] === 0) {
            return redirect()->route('home')->with('status', 'Your cart is empty.');
        }

        return view('checkout', ['cart' => $summary, 'isOpen' => Hours::isOpen()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $summary = $this->cart->summary();

        if ($summary['count'] === 0) {
            return redirect()->route('home')->with('status', 'Your cart is empty.');
        }

        $data = $request->validate([
            'mode' => ['required', Rule::in(['pickup', 'delivery'])],
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['required_if:mode,delivery', 'nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Mode may have been changed on the checkout form; re-price with it.
        $this->cart->preferences($data['mode'], $data['address'] ?? null);
        $summary = $this->cart->summary();

        if (! Hours::isOpen()) {
            return back()->withInput()->withErrors(['cart' => "We're closed right now. Today's hours: " . Hours::todayLabel() . '.']);
        }

        if (! $summary['all_available']) {
            return back()->withInput()->withErrors(['cart' => 'Some items in your cart are not available right now. Please remove them and try again.']);
        }

        $order = DB::transaction(function () use ($data, $summary) {
            $order = Order::create([
                'number' => $this->makeNumber(),
                'mode' => $data['mode'],
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['mode'] === 'delivery' ? $data['address'] : null,
                'notes' => $data['notes'] ?? null,
                'subtotal_cents' => $summary['subtotal_cents'],
                'discount_cents' => $summary['discount_cents'],
                'tax_cents' => $summary['tax_cents'],
                'delivery_fee_cents' => $summary['fee_cents'],
                'total_cents' => $summary['total_cents'],
            ]);

            foreach ($summary['lines'] as $line) {
                $order->items()->create([
                    'menu_item_id' => $line['id'],
                    'name' => $line['name'],
                    'price_cents' => $line['price_cents'],
                    'quantity' => $line['quantity'],
                ]);
            }

            return $order;
        });

        $this->cart->clear();

        return redirect()->route('orders.show', $order);
    }

    public function show(Order $order): View
    {
        return view('order', ['order' => $order->load('items')]);
    }

    private function makeNumber(): string
    {
        do {
            $number = 'JP-' . Str::upper(Str::random(8));
        } while (Order::where('number', $number)->exists());

        return $number;
    }
}
