<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Support\Hours;
use App\Support\Money;

class Cart
{
    private const KEY = 'cart';
    public const MAX_QTY = 20;

    private function data(): array
    {
        return session(self::KEY, ['items' => [], 'mode' => 'pickup', 'address' => '']);
    }

    private function save(array $data): void
    {
        session([self::KEY => $data]);
    }

    public function add(int $id, int $qty = 1): void
    {
        $d = $this->data();
        $d['items'][$id] = min(self::MAX_QTY, ($d['items'][$id] ?? 0) + $qty);
        $this->save($d);
    }

    public function set(int $id, int $qty): void
    {
        $d = $this->data();
        if ($qty <= 0) {
            unset($d['items'][$id]);
        } else {
            $d['items'][$id] = min(self::MAX_QTY, $qty);
        }
        $this->save($d);
    }

    public function remove(int $id): void
    {
        $this->set($id, 0);
    }

    public function clear(): void
    {
        $d = $this->data();
        $d['items'] = [];
        $this->save($d);
    }

    public function mode(): string
    {
        return $this->data()['mode'];
    }

    public function address(): string
    {
        return $this->data()['address'];
    }

    public function preferences(?string $mode, ?string $address): void
    {
        $d = $this->data();
        if ($mode !== null) {
            $d['mode'] = $mode;
        }
        if ($address !== null) {
            $d['address'] = $address;
        }
        $this->save($d);
    }

    /**
     * Full priced view of the cart. Lines whose item was deactivated or deleted are dropped.
     */
    public function summary(): array
    {
        $d = $this->data();
        $now = Hours::now();
        $menu = MenuItem::with('category')
            ->where('is_active', true)
            ->whereIn('id', array_keys($d['items']))
            ->get()
            ->keyBy('id');

        $lines = [];
        $subtotal = 0;
        $count = 0;
        $allAvailable = true;

        foreach ($d['items'] as $id => $qty) {
            $item = $menu->get($id);
            if (! $item) {
                continue;
            }
            $available = Hours::categoryAvailable($item->category, $now);
            $allAvailable = $allAvailable && $available;
            $line = $item->price_cents * $qty;
            $subtotal += $line;
            $count += $qty;
            $lines[] = [
                'id' => $item->id,
                'name' => $item->name,
                'quantity' => $qty,
                'price_cents' => $item->price_cents,
                'price' => Money::format($item->price_cents),
                'line_cents' => $line,
                'line' => Money::format($line),
                'available' => $available,
                'reason' => $available ? null : Hours::unavailableReason($item->category),
            ];
        }

        $discount = (int) round($subtotal * config('restaurant.online_discount_rate'));
        $tax = (int) round(($subtotal - $discount) * config('restaurant.tax_rate'));
        $fee = ($d['mode'] === 'delivery' && $subtotal > 0) ? config('restaurant.delivery_fee_cents') : 0;
        $total = $subtotal - $discount + $tax + $fee;

        return [
            'lines' => $lines,
            'count' => $count,
            'mode' => $d['mode'],
            'address' => $d['address'],
            'estimate' => config('restaurant.estimates.' . $d['mode']),
            'all_available' => $allAvailable,
            'subtotal_cents' => $subtotal,
            'discount_cents' => $discount,
            'tax_cents' => $tax,
            'fee_cents' => $fee,
            'total_cents' => $total,
            'subtotal' => Money::format($subtotal),
            'discount' => Money::format($discount),
            'tax' => Money::format($tax),
            'fee' => Money::format($fee),
            'total' => Money::format($total),
        ];
    }
}
