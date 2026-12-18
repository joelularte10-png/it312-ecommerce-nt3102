<?php

namespace Tests\Feature\Cart;

use App\Models\User;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_customer_can_update_quantity_and_subtotal(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('stock', 3)->firstOrFail();
        $item = CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => 3])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success', $product->name.' quantity updated.');

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 3,
        ]);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('₱'.number_format((float) $product->price * 3, 2));
    }

    public function test_customer_cannot_update_quantity_above_stock(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('stock', 3)->firstOrFail();
        $item = CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => 4])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', "You can only have up to 3 units of {$product->name} in your cart.");

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 2,
        ]);
    }

    public function test_setting_quantity_to_zero_removes_the_cart_item(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $item = CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => '0'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('success', 'Item removed from your cart.');

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_customer_cannot_update_another_users_cart_item(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $item = CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($admin)
            ->patch(route('cart.update', $item), ['quantity' => 2])
            ->assertForbidden();

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_quantity_must_be_a_non_negative_integer(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $item = CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        foreach ([-1, '1.5'] as $quantity) {
            $this->actingAs($customer)
                ->patch(route('cart.update', $item), ['quantity' => $quantity])
                ->assertSessionHasErrors('quantity');
        }

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 1,
        ]);
    }
}
