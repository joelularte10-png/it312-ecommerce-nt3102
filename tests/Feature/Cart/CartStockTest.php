<?php

namespace Tests\Feature\Cart;

use App\Models\User;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartStockTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_add_rejects_quantities_above_stock_including_existing_cart_quantity(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::where('stock', 3)->firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 4])
            ->assertRedirect()
            ->assertSessionHas('error', "You can only have up to 3 units of {$product->name} in your cart.");

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 2])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 2])
            ->assertRedirect()
            ->assertSessionHas('error', "You can only have up to 3 units of {$product->name} in your cart.");

        $this->assertSame(2, CartItem::where('user_id', $customer->id)
            ->where('product_id', $product->id)
            ->value('quantity'));
    }
}
