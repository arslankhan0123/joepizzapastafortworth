<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Order;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MenuSeeder::class);
        // Monday 12:00 in Fort Worth: open, lunch window, weekday.
        $this->travelTo(now('America/Chicago')->setDate(2026, 12, 7)->setTime(12, 0));
    }

    private function item(string $name, string $category): MenuItem
    {
        return MenuItem::where('name', $name)->whereHas('category', fn ($q) => $q->where('name', $category))->firstOrFail();
    }

    public function test_storefront_lists_menu_and_open_status(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Meat Lover&#039;s Pizza', false)
            ->assertSee('Open now')
            ->assertSee(config('restaurant.street'))
            ->assertSee(config('restaurant.phone'));
    }

    public function test_cart_totals_apply_discount_and_tax(): void
    {
        $pizza = $this->item('Cheese Pizza', 'Pizza'); // 10.50

        $this->postJson('/cart/items', ['menu_item_id' => $pizza->id])->assertOk();
        $res = $this->postJson('/cart/items', ['menu_item_id' => $pizza->id])->assertOk();

        $res->assertJsonPath('subtotal_cents', 2100)
            ->assertJsonPath('discount_cents', 105)       // 5%
            ->assertJsonPath('tax_cents', 165)            // 8.25% of 1995, rounded
            ->assertJsonPath('total_cents', 2160);
    }

    public function test_quantity_update_and_remove(): void
    {
        $pizza = $this->item('Cheese Pizza', 'Pizza');
        $this->postJson('/cart/items', ['menu_item_id' => $pizza->id]);

        $this->patchJson("/cart/items/{$pizza->id}", ['quantity' => 3])->assertJsonPath('count', 3);
        $this->deleteJson("/cart/items/{$pizza->id}")->assertJsonPath('count', 0);
    }

    public function test_lunch_items_blocked_outside_lunch_window(): void
    {
        $lunch = $this->item('Chicken Parmigiana Lunch', 'Lunch Entrees');
        $this->postJson('/cart/items', ['menu_item_id' => $lunch->id])->assertOk();

        $this->travelTo(now('America/Chicago')->setTime(16, 0));
        $other = $this->item('Chicken Marsala Lunch', 'Lunch Entrees');
        $this->postJson('/cart/items', ['menu_item_id' => $other->id])->assertStatus(422);
    }

    public function test_lunch_specials_blocked_on_weekends(): void
    {
        $this->travelTo(now('America/Chicago')->setDate(2026, 12, 12)->setTime(12, 0)); // Saturday
        $special = $this->item("#1 Joe's Lunch Special", "Joe's Lunch Specials");
        $this->postJson('/cart/items', ['menu_item_id' => $special->id])->assertStatus(422);
    }

    public function test_pickup_checkout_creates_order_and_clears_cart(): void
    {
        $pizza = $this->item('Cheese Pizza', 'Pizza');
        $this->postJson('/cart/items', ['menu_item_id' => $pizza->id]);

        $response = $this->post('/checkout', [
            'mode' => 'pickup', 'customer_name' => 'Sam', 'phone' => '8175550100',
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(1, $order->items()->count());
        $this->assertSame('pickup', $order->mode);
        $this->getJson('/cart')->assertJsonPath('count', 0);
        $this->get(route('orders.show', $order))->assertOk()->assertSee($order->number);
    }

    public function test_delivery_requires_address(): void
    {
        $pizza = $this->item('Cheese Pizza', 'Pizza');
        $this->postJson('/cart/items', ['menu_item_id' => $pizza->id]);

        $this->post('/checkout', ['mode' => 'delivery', 'customer_name' => 'Sam', 'phone' => '8175550100'])
            ->assertSessionHasErrors('address');
        $this->assertSame(0, Order::count());
    }

    public function test_cannot_checkout_when_closed(): void
    {
        $pizza = $this->item('Cheese Pizza', 'Pizza');
        $this->postJson('/cart/items', ['menu_item_id' => $pizza->id]);

        $this->travelTo(now('America/Chicago')->setTime(22, 30));
        $this->post('/checkout', ['mode' => 'pickup', 'customer_name' => 'Sam', 'phone' => '8175550100'])
            ->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
    }
}
