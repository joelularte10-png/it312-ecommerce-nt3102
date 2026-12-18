# Cart & Wishlist

> [!IMPORTANT]
> **NT 3102 · Group 7** owns this module.

## Team — Group 7
| | |
| --- | --- |
| Group GitHub account | _not set yet: add it in your first PR_ |
| Members | 4 (names are in the class tracker) |

## Scope
Shopping cart (add, update quantity, remove, subtotal) and wishlist (save for later, move to cart). The cart is stored in the database, so it survives logout.

## Progress
**Difficulty:** Easy · starter about 25% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `cart_items` and `wishlist_items` tables and models
> - [x] Add to cart, cart page with subtotal
> - [x] `CartService::getItems()`, `getSubtotal()`, `clear()`

**Your work: Must items (graded)**
- [x] 1. Stock check when adding (`CatalogServiceInterface::isAvailable`)
- [x] 2. Update quantity, with ownership check
- [ ] 3. Remove item, with ownership check
- [ ] 4. Wishlist: add/remove on the product page and a wishlist page + feature tests (stock limit, another user's item gives 403)

**Your work: Stretch items (bonus, after all Musts)**
- [ ] Move a wishlist item to the cart
- [ ] Cart item count in the nav (coordinate with Platform team; layout is shared)

## Interface provided — `App\Contracts\CartServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `getItems` | `int $userId` | `Collection` of `CartItem` with `product` | Done |
| `getSubtotal` | `int $userId` | `float` | Done |
| `clear` | `int $userId` | `void` | Done |

## Events
- Fires: none
- Listens to: none

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Users team | `auth` | Cart belongs to a user |
| Catalog team | `CatalogServiceInterface::isAvailable`, `Product` | Stock check, product data |
| Orders team | route `checkout.show` | Checkout button |

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `cart_items` | user_id, product_id, quantity (unique user+product) | `database/migrations/2026_01_02_000400_create_cart_tables.php` |
| `wishlist_items` | user_id, product_id (unique user+product) | same file |

## Routes
| Method | URI | Controller@action | Middleware |
| --- | --- | --- | --- |
| GET | `/cart` | `CartController@index` | auth |
| POST | `/cart/{product}` | `CartController@add` — rejects inactive products and quantities above available stock, including the amount already in the cart | auth |
| PATCH | `/cart/items/{item}` | `CartController@update` — owner-only quantity update; quantity 0 removes the item, positive quantities are stock-checked | auth |

## Setup and testing
- Manual test: log in as `customer@shop.test`, add a product, update its quantity in `/cart`, and set the quantity to 0 to remove it
- Automated tests: `php artisan test --filter=CartUpdateTest` and `php artisan test --filter=CartStockTest`

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-18 | Must 1 done: add-to-cart checks the requested total against active product stock and shows an error when unavailable | — | Cart team |
| 2026-12-18 | Must 2 done: update cart quantities with ownership and stock checks; quantity 0 removes the item | — | Cart team |
