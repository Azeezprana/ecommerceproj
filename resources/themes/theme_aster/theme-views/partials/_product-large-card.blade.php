
<?php
$overallRating = $product->reviews ? \App\CPU\ProductManager::get_overall_rating($product->reviews) : [0,0];
$is_mrp_strike=\App\CPU\Helpers::get_business_settings('save_discount_show_on_strike_mrp');
$discount = json_decode($product->resolved_discount_json, true);
$sellingPrice = $product->final_price ?? $product->unit_price;
$discount['discount'] = !empty($product->final_discount) && $product->final_discount == 1 ? 0 : $discount['discount'];

$cartItem = (function() use ($product) {
    if (auth('customer')->id()) {
        return \App\Model\Cart::where('product_id', $product->id)
            ->where('customer_id', auth('customer')->id())
            ->first();
    }

    $offlineCart = session('offline_cart', []);
    if (is_string($offlineCart)) {
        $offlineCart = json_decode($offlineCart, true) ?: [];
    }
    return collect($offlineCart)->firstWhere('product_id', $product->id);
})();

$maxOrderQty   = json_decode($product->resolved_discount_json)->max_order_qty ?? 0;
$isLoggedIn    = auth('customer')->id() ? 1 : 0;
$ratingValue   = isset($overallRating[0]) ? number_format($overallRating[0], 1) : '0.0';
$reviewsCount  = $product->reviews->count();
$packText      = isset($product['origin']) && !empty($product['origin']) ? $product['origin'] : '1 pack';

$hasNoVariant = isset($product->variation) && count(json_decode($product->variation, true)) == 0;
$isPhysical = $product->product_type === 'physical';
$isOutOfStock = $isPhysical && $hasNoVariant && $product->current_stock < 1;

// Notify me setting
$notifyMeSetting = \App\Model\BusinessSetting::where('type', 'notify_me')->pluck('value')->first() ?? 0;

$buttonText = "Add";
$buttonTitle = "Add";

if ($isOutOfStock) {
    if ($notifyMeSetting == 1) {
        $buttonTitle = "Notify Me";
        $buttonText = "Notify";
    } else {
        $buttonTitle = "Out of Stock";
        $buttonText = "Out of.."; 
    }
    // 🔥 OVERRIDE styling for out-of-stock
    $btnStyle = "background-color:#dc3545; border-color:#dc3545; color:#ffffff;";
}
?>

<div class="product-card" onclick="handleProductCardClick(
         {{ $product->id }},
         '{{ route('product', $product->slug) }}'
     )">
    {{-- image + discount + action icons --}}
    <div class="product-card__image-wrapper">
        @if(!empty($discount) && isset($discount['discount']) && $discount['discount'] > 0)
            <span class="product-card__discount-pill">
                @if ($discount['discount_type'] == 'percent')
                    {{ round($discount['discount'], $web_config['decimal_point_settings']) }}% OFF
                @elseif($discount['discount_type'] =='flat')
                    {{ \App\CPU\Helpers::currency_converter($discount['discount']) }} OFF
                @endif
            </span>
        @elseif($product->mrp_price && $product->mrp_price > $sellingPrice &&  $is_mrp_strike == 1)
            @php($discount_fianl = (($product->mrp_price - $sellingPrice) / $product->mrp_price) * 100)
            @php($discount_fianl = round($discount_fianl)) 
            @if($discount_fianl>0)
                <span class="product-card__discount-pill">
                    -{{ $discount_fianl }}% OFF
                </span>
            @endif
        @endif

        @php($wishlist = count($product->wish_list)>0 ? 1 : 0)
        @php($compare_list = count($product->compare_list)>0 ? 1 : 0)
        <div class="product-card__actions">
            <a href="javascript:void(0)"
               onclick="event.stopPropagation();addWishlist('{{ $product['id'] }}','{{ route('store-wishlist') }}')"
               id="wishlist-{{ $product['id'] }}"
               class="btn-wishlist product-card__icon stopPropagation add_to_wishlist wishlist-{{ $product['id'] }} {{ $wishlist == 1 ? 'wishlist_icon_active' : '' }}"
               title="{{ translate('add_to_wishlist') }}">
                <i class="bi"></i>
            </a>
        </div>

        <img
            src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$product['thumbnail']}}"
            onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
            class="product-card__image"
            loading="lazy"
            alt="{{ $product['name'] }}"
        >

        {{-- Sold out overlay (optional) --}}
        @if(($product['product_type'] == 'physical') && ($product['current_stock'] < 1))
            <div class="product__notify">
                {{ translate('sorry') }}, {{ translate('this_item_is_currently_sold_out') }}
            </div>
        @endif
    </div>

    {{-- body --}}
     <div class="product-card__body">
    {{-- PRICE + ADD / QTY --}}
    <div class="product-card__price-row">
        <div class="product-card__price-col">
            <div class="product-card__price-current">
                {{ \App\CPU\Helpers::currency_converter(
                    $sellingPrice - \App\CPU\Helpers::get_product_discount($product,$sellingPrice)
                ) }}
            </div>

            @if(!empty($discount) && isset($discount['discount']) && $discount['discount'] > 0)
                <div class="product-card__price-old">
                    {{ \App\CPU\Helpers::currency_converter($sellingPrice) }}
                </div>
            @elseif($product->mrp_price && $product->mrp_price > $sellingPrice &&  $is_mrp_strike == 1)
                <div class="product-card__price-old">
                    {{ \App\CPU\Helpers::currency_converter($product->mrp_price) }}
                </div>
            @endif
        </div>

        <div class="product-card__action" id="cart-controls-{{ $product->id }}">
            {{-- Add button --}}
            <button type="button"
                    class="product-card__add-btn add-to-cart"
                    onclick="showQtyControls(event, {{ $product->id }}, {{ $maxOrderQty }}, {{ $isLoggedIn }})"
                    style="{{ $btnStyle ?? '' }} {{ $cartItem ? 'display:none !important;' : '' }}">
                {{ $buttonText }}
            </button>

            {{-- Qty controls --}}
            <div class="product-card__qty-controls"
                 id="qty-controls-{{ $product->id }}"
                 style="{{ $cartItem ? '' : 'display:none !important;' }}"
                 data-cart-key="{{ $cartItem['id'] ?? $cartItem->id ?? '' }}">
                <button class="qty-btn qty-btn--minus"
                        onclick="updateCartQty(event, {{ $product->id }}, -1, 'minus')">–</button>

                <input type="text"
                       id="cart-qty-{{ $product->id }}"
                       value="{{ $cartItem['quantity'] ?? $cartItem->quantity ?? ($product->minimum_order_qty ?? 1) }}"
                       min="{{ $product->minimum_order_qty ?? 1 }}"
                       max="{{ $product->product_type === 'physical' ? $product->current_stock : 100 }}"
                       class="qty-input"
                       readonly>

                <button class="qty-btn qty-btn--plus"
                        onclick="updateCartQty(event, {{ $product->id }}, 1, 'plus')">+</button>
            </div>
        </div>
    </div>

    {{-- NAME + PACK + RATING (same structure as category card) --}}
    <div class="product-info">
        <div class="product-name">
            {{ \Illuminate\Support\Str::limit($product['name'], 60) }}
        </div>

        <div class="product-pack">
            {{ $packText }}
        </div>
        @if(\App\CPU\Helpers::get_business_settings('review_option_disable') == 0)
        <div class="product-card__rating-row">
            <span class="product-card__rating-count">
                <i class="bi bi-star-fill rating-star"></i>
                {{ $ratingValue }}
            </span>
            <span class="product-card__rating-count">
                ({{ $reviewsCount }})
            </span>
        </div>
        @endif
    </div>
</div>
</div>


<script>
function showQtyControls(e, productId, maxOrderQty, isLoggedIn) {   
    if (e) e.stopPropagation();

     if (maxOrderQty > 0 && isLoggedIn === 0) {
        // Show login modal instead of adding to cart
        $('#loginModal').modal('show'); // Bootstrap example
        return;
    }

    $.ajax({
        url: "{{ url('cart/check-variation') }}/" + productId, // New route to check variation
        method: "GET",
        success: function (response) {
            if (response.has_variation) {
                quickView(productId, response.url);
                return; 
            }
            $.ajax({
                url: "{{ route('cart.add') }}",
                method: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    id: productId,
                    quantity: 1
                },
                success: function (response) {
                    if (response.status == 1) {
                        console.log("Add to cart response:", response);
                        const addButton = document.querySelector(`#cart-controls-${productId} .add-to-cart`);
                        const qtyControls = document.getElementById(`qty-controls-${productId}`);
                        addButton.style.display = 'none';
                        qtyControls.style.display = 'flex';
                        qtyControls.dataset.cartKey = response.cart_key;
                        $(`#cart-qty-${productId}`).val(1);
                        updateNavCart();
                        toastr.success("An item has been added to your Cart Successfully.", {
                            CloseButton: true,
                            ProgressBar: true,
                            timeOut: 3000,
                        });
                    } else {
                        toastr.warning(response.message, {
                            CloseButton: true,
                            ProgressBar: true,
                            timeOut: 3000,
                        });
                    }
                },
                error: function (jqXHR) {
                    console.error("Add to cart error:", jqXHR.responseText);
                    toastr.error("Error while adding to cart.", {
                        CloseButton: true,
                        ProgressBar: true,
                        timeOut: 3000,
                    });
                }
            });
        },
        error: function () {
            toastr.error("Error checking product variation.");
        }
    });
}

function updateCartQty(e, productId, change, eventType) {
    if (e) e.stopPropagation();

    const qtyElement = $(`#cart-qty-${productId}`);
    const inputEl = $(`.cart_quantity_of_${productId}`); // Optional: cart dropdown input
    const visualEl = $(`.cart_quantity_${productId}`);   // Optional: cart dropdown visual
    const minQty = parseInt(qtyElement.attr('min')) || 1;
    const cartKey = document.getElementById(`qty-controls-${productId}`).dataset.cartKey;

    if (!cartKey) {
        console.error("Cart key not found for product:", productId);
        toastr.error("Cart item not found. Please try adding again.");
        return;
    }

    let currentQty = parseInt(qtyElement.text()) || parseInt(qtyElement.val()) || 1;
    let newQty = currentQty + (parseInt(change) || 0);

    const token = "{{ csrf_token() }}";
    const remove_url = "{{ route('cart.remove') }}";
    const update_quantity_url = "{{ route('cart.updateQuantity.guest') }}";

    // Remove if trying to go below min or pressing minus at min
    if ((currentQty === minQty && eventType === 'minus') || newQty <= 0) {
        $.ajax({
            url: remove_url,
            type: 'POST',
            data: { _token: token, key: cartKey },
            success: function (response) {
                console.log("Remove from cart response:", response);
                // Check for successful removal in both offline and online cases
                const offlineSuccess = Array.isArray(response[0]);
                const hasMsg = response.message !== undefined && response.message !== null;
            
                if (offlineSuccess || hasMsg) {
                    updateNavCart();
                    toastr.info(response.message, { CloseButton: true, ProgressBar: true });
            
                    const addButton = document.querySelector(`#cart-controls-${productId} .add-to-cart`);
                    const qtyControls = document.getElementById(`qty-controls-${productId}`);
                    addButton.style.display = 'block';
                    qtyControls.style.setProperty('display', 'none', 'important');
                    qtyElement.val(minQty);
                    if (inputEl.length) inputEl.val(minQty);
                    if (visualEl.length) visualEl.html(minQty);
                    delete qtyControls.dataset.cartKey; // clear cartKey
                } else {
                    toastr.error(response.message || "Failed to remove from cart");
                }
            },
            error: function (jqXHR) {
                console.error("Remove from cart error:", jqXHR.responseText);
                toastr.error("Error removing from cart: " + (jqXHR.responseText || ''));
            }
        });
        return;
    }

    // Optimistic UI update
    qtyElement.val(newQty);
    if (inputEl.length) inputEl.val(newQty);
    if (visualEl.length) visualEl.html(newQty);

    // Update quantity
    $.ajax({
        url: update_quantity_url,
        type: 'POST',
        data: { _token: token, key: cartKey, product_id: productId, quantity: newQty },
        success: function (response) {
            console.log("Update quantity response:", response);
            if (response.status == 1) {
                updateNavCart();
                if (newQty > currentQty) {
                    toastr.success("Qty of this item has been increased.", { CloseButton: true, ProgressBar: true });
                } else {
                    toastr.info("Qty of this item has been reduced.", { CloseButton: true, ProgressBar: true });
                }
            } else {
            toastr.error(response.message || "Failed to update quantity");
            qtyElement.val(currentQty);
            if (inputEl.length) inputEl.val(currentQty);
            if (visualEl.length) visualEl.html(currentQty);
            return;
            }

            // Authoritative sync from server
            const respQty = parseInt(response.qty) || newQty;
            qtyElement.val(respQty);;
            if (inputEl.length) inputEl.val(respQty);
            if (visualEl.length) visualEl.html(respQty);

            if (response.total_price !== undefined) $(".cart_total_amount").html(response.total_price);
            if (response.discount_price !== undefined) $(`.discount_price_of_${productId}`).html(response.discount_price);
            if (response.quantity_price !== undefined) $(`.quantity_price_of_${productId}`).html(response.quantity_price);
        },
        error: function (jqXHR) {
            console.error("Update quantity error:", jqXHR.responseText);
            toastr.error("Error updating quantity: " + (jqXHR.responseText || ''));
            qtyElement.val(currentQty);
            if (inputEl.length) inputEl.val(currentQty);
            if (visualEl.length) visualEl.html(currentQty);
        }
    });
}
</script>