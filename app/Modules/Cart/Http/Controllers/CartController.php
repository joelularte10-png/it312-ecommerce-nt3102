<?php

namespace App\Modules\Cart\Http\Controllers;

use App\Contracts\CartServiceInterface;
use App\Contracts\CatalogServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Cart\Models\CartItem;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        private CartServiceInterface $cart,
        private CatalogServiceInterface $catalog,
    ) {}

    public function index(Request $request)
    {
        $items = $this->cart->getItems($request->user()->id);
        $subtotal = $this->cart->getSubtotal($request->user()->id);

        return view('cart::index', compact('items', 'subtotal'));
    }

    public function add(Request $request, int $productId)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);
        $product = $this->catalog->getProduct($productId);

        if ($product === null) {
            return back()->with('error', 'This product is no longer available.');
        }

        $item = CartItem::firstOrNew([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);
        $newQuantity = ($item->quantity ?? 0) + $data['quantity'];

        if (! $this->catalog->isAvailable($product->id, $newQuantity)) {
            return back()->with('error', "You can only have up to {$product->stock} units of {$product->name} in your cart.");
        }

        $item->quantity = $newQuantity;
        $item->save();

        return redirect()->route('cart.index')->with('success', $product->name.' added to cart.');
    }

    // TODO (Cart team): update(Request $request, CartItem $item)  - change quantity
    // TODO (Cart team): remove(Request $request, CartItem $item)  - delete one item
    // Both must check that $item->user_id is the logged-in user.
}
