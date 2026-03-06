
@php
    $overallRating = $product->reviews ? \App\CPU\ProductManager::get_overall_rating($product->reviews) : [0,0];
    $is_mrp_strike = \App\CPU\Helpers::get_business_settings('save_discount_show_on_strike_mrp');
    $discount      = json_decode($product->resolved_discount_json, true);
    $sellingPrice = $product->final_price ?? $product->unit_price;
    $discount['discount'] = !empty($product->final_discount) && $product->final_discount == 1 ? 0 : $discount['discount'];

    $cartItem = (function() use ($product) {
        if (auth('customer')->check()) {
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
    $packText      = isset($product['origin']) && !empty($product['origin']) ? $product['origin'] : '1 pack';
    $ratingValue   = isset($overallRating[0]) ? number_format($overallRating[0], 1) : '0.0';
    $reviewsCount  = $product->reviews->count();
    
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
@endphp



<div class="product-card category-card"
     onclick="handleProductCardClick(
         {{ $product->id }},
         '{{ route('product', $product->slug) }}'
     )">

    {{-- IMAGE + BADGES + ICONS --}}
    <div class="product-card__image-wrapper">
        {{-- Flash deal power badge --}}
        @if(isset($product->flash_deal_status) && $product->flash_deal_status == 1)
            <div class="product__power-badge">
                <img src="{{ theme_asset('assets/img/svg/power.svg') }}" alt="" class="svg text-white">
            </div>
        @endif

        {{-- Discount pill --}}
        @if($discount['discount'] > 0)
            <span class="product-card__discount-pill">
                @if ($discount['discount_type'] == 'percent')
                    {{ round($discount['discount'], $web_config['decimal_point_settings']) }}% OFF
                @elseif($discount['discount_type'] == 'flat')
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

        {{-- Wishlist --}}
        @php($wishlist = count($product->wish_list)>0 ? 1 : 0)
        @php($compare_list = count($product->compare_list)>0 ? 1 : 0)
        <div class="product-card__actions">
            <a href="javascript:void(0)"
               onclick="event.stopPropagation();addWishlist('{{ $product['id'] }}','{{ route('store-wishlist') }}')"
               id="wishlist-{{ $product['id'] }}"
               class="btn-wishlist product-card__icon add_to_wishlist wishlist-{{ $product['id'] }} {{ $wishlist == 1 ? 'wishlist_icon_active' : '' }}"
               title="{{ translate('add_to_wishlist') }}">
                <i class="bi"></i>
            </a>
        </div>

        {{-- Product image --}}
        <img
            src="{{ \App\CPU\ProductManager::product_image_path('thumbnail') }}/{{ $product['thumbnail'] }}"
            onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
            alt="{{ $product['name'] }}"
            loading="lazy"
            class="product-card__image prod-category-img"
        >

        {{-- Sold out overlay (optional) --}}
        @if(($product['product_type'] == 'physical') && ($product['current_stock'] < 1))
            <div class="product__notify">
                {{ translate('sorry') }}, {{ translate('this_item_is_currently_sold_out') }}
            </div>
        @endif
    </div>

    {{-- BODY --}}
    <div class="product-card__body">
        {{-- PRICE + ADD / QTY --}}
        <div class="product-card__price-row">
            <div class="product-card__price-col">
                <div class="product-card__price-current">
                    {{ \App\CPU\Helpers::currency_converter(
                        $sellingPrice - \App\CPU\Helpers::get_product_discount($product,$sellingPrice)
                    ) }}
                    
                    
                </div>
                @if($discount['discount'] > 0)
                    <div class="product-card__price-old">
                        {{ \App\CPU\Helpers::currency_converter($sellingPrice) }}
                    </div>
                @elseif($product->mrp_price && $product->mrp_price > $sellingPrice &&  $is_mrp_strike == 1)
                    <div class="product-card__price-old">
                        {{ \App\CPU\Helpers::currency_converter($product->mrp_price) }}
                    </div>
                @endif
            </div>

            <div class="product-card__action" id="category-cart-controls-{{ $product->id }}">
                {{-- Add button --}}
                <button type="button"
                        title="{{ $buttonTitle }}"
                        class="product-card__add-btn category-add-to-cart"
                        onclick="categoryShowQtyControls(event, {{ $product->id }}, {{ $maxOrderQty }}, {{ $isLoggedIn }})"
                        style="{{ $btnStyle ?? '' }} {{ $cartItem ? 'display:none !important;' : '' }}">
                    {{ $buttonText }}
                </button>

                {{-- Qty controls --}}
                <div class="product-card__qty-controls qty-controls"
                     id="category-qty-controls-{{ $product->id }}"
                     style="{{ $cartItem ? '' : 'display:none !important;' }}"
                     data-cart-key="{{ $cartItem['id'] ?? $cartItem->id ?? '' }}">
                    <button class="qty-btn qty-btn--minus"
                            onclick="categoryUpdateCartQty(event, {{ $product->id }}, -1, 'minus')">–</button>

                    <input type="text"
                           id="category-cart-qty-{{ $product->id }}"
                           value="{{ $cartItem['quantity'] ?? $cartItem->quantity ?? ($product->minimum_order_qty ?? 1) }}"
                           min="{{ $product->minimum_order_qty ?? 1 }}"
                           max="{{ $product->product_type === 'physical' ? $product->current_stock : 100 }}"
                           class="qty-input"
                           readonly>

                    <button class="qty-btn qty-btn--plus"
                            onclick="categoryUpdateCartQty(event, {{ $product->id }}, 1, 'plus')">+</button>
                </div>
            </div>
        </div>

        {{-- NAME + PACK --}}
        <div class="product-info">
            {{-- NAME – up to 3 lines with ellipsis --}}
            <div class="product-name d-block"
                 title="{{ $product['name'] }}">
                {{ $product['name'] }}
            </div>

            <?php
                // Clean pack text
                $cleanPackText = trim(preg_replace('/\s+/', ' ', strip_tags($packText)));
            ?>

            {{-- PACK – single line, ellipsis --}}
            <div class="product-pack text-truncate d-block"
                 title="{{ $cleanPackText }}">
                {{ $cleanPackText }}
            </div>

            {{-- RATING ROW --}}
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
function categoryShowQtyControls(e, productId, maxOrderQty, isLoggedIn) {
    if (e) e.stopPropagation();
    if (maxOrderQty > 0 && isLoggedIn === 0) {
        // Show login modal instead of adding to cart
        $('#loginModal').modal('show'); // Bootstrap example
        return;
    }

    $.ajax({
        url: "{{ url('cart/check-variation') }}/" + productId,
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
                        const addButton = document.querySelector(`#category-cart-controls-${productId} .category-add-to-cart`);
                        const qtyControls = document.getElementById(`category-qty-controls-${productId}`);
                        // Update all matching Add/Qty controls in DOM
                        $(`[id="category-cart-controls-${productId}"] .category-add-to-cart`).css("display", "none");
                        $(`[id="category-cart-controls-${productId}"] .qty-controls`)
                            .css("display", "flex")
                            .attr("data-cart-key", response.cart_key);
                        $(`[id="category-cart-qty-${productId}"]`).val(1);

                        qtyControls.dataset.cartKey = response.cart_key;
                        $(`#category-cart-qty-${productId}`).val(1); // Using input

                        updateNavCart();
                        toastr.success("An item has been added to your Cart Successfully.", { CloseButton: true, ProgressBar: true, timeOut: 3000 });
                    } else {
                        toastr.warning(response.message, { CloseButton: true, ProgressBar: true, timeOut: 3000 });
                    }
                },
                error: function (jqXHR) {
                    toastr.error("Error while adding to cart.");
                }
            });
        },
        error: function () {
            toastr.error("Error checking product variation.");
        }
    });
}



function categoryUpdateCartQty(e, productId, change, eventType) {
    if (e) e.stopPropagation();

    // Use jQuery attribute equals selector to select all matching qty inputs
    const qtyElements = $(`[id="category-cart-qty-${productId}"]`);
    const inputEls = $(`.cart_quantity_of_${productId}`);
    const visualEls = $(`.cart_quantity_${productId}`);

    // Assuming all qty inputs will have the same min attribute value
    const minQty = parseInt(qtyElements.first().attr('min')) || 1;

    const qtyControls = $(`[id="category-qty-controls-${productId}"]`).first();
    const cartKey = qtyControls.attr("data-cart-key");

    if (!cartKey) {
        console.error("Cart key not found for category product:", productId);
        toastr.error("Cart item not found. Please try adding again.");
        return;
    }

    let currentQty = parseInt(qtyElements.first().val()) || 1;
    let newQty = currentQty + (parseInt(change) || 0);

    const token = "{{ csrf_token() }}";
    const remove_url = "{{ route('cart.remove') }}";
    const update_quantity_url = "{{ route('cart.updateQuantity.guest') }}";

    if ((currentQty === minQty && eventType === 'minus') || newQty <= 0) {
        $.ajax({
            url: remove_url,
            type: 'POST',
            data: { _token: token, key: cartKey },
            success: function (response) {
                console.log("Category remove response:", response);

                const offlineSuccess = Array.isArray(response[0]);
                const hasMsg = response.message !== undefined && response.message !== null;

                if (offlineSuccess || hasMsg) {
                    updateNavCart();
                    toastr.info(response.message || "Removed from cart", { CloseButton: true, ProgressBar: true });

                    // Show Add button and hide qty controls in all matching instances
                    $(`[id="category-cart-controls-${productId}"] .category-add-to-cart`).css("display", "block");
                    $(`[id="category-cart-controls-${productId}"] .qty-controls`).each(function() {
                        this.style.setProperty('display', 'none', 'important');
                        this.removeAttribute('data-cart-key');                  
                    });


                    qtyElements.val(minQty);
                    inputEls.val(minQty);
                    visualEls.html(minQty);
                } else {
                    toastr.error(response.message || "Failed to remove from cart");
                }
            },
            error: function (jqXHR) {
                console.error("Category remove error:", jqXHR.responseText);
                toastr.error("Error removing from cart: " + (jqXHR.responseText || ''));
            }
        });
        return;
    }

    // Optimistic UI update on all matching qty inputs, inputs, and visuals
    qtyElements.val(newQty);
    inputEls.val(newQty);
    visualEls.html(newQty);

    $.ajax({
        url: update_quantity_url,
        type: 'POST',
        data: { _token: token, key: cartKey, product_id: productId, quantity: newQty },
        success: function (response) {
            console.log("Category update qty response:", response);
            if (response.status == 1) {
                updateNavCart();
                if (newQty > currentQty) {
                    toastr.success("Qty of this item has been increased.", { CloseButton: true, ProgressBar: true });
                } else {
                    toastr.info("Qty of this item has been reduced.", { CloseButton: true, ProgressBar: true });
                }
            } else {
                toastr.error(response.message || "Failed to update quantity");

                // Revert all matched qty elements on failure
                qtyElements.val(currentQty);
                inputEls.val(currentQty);
                visualEls.html(currentQty);
                return;
            }

            // Authoritative sync from server for all relevant elements
            const respQty = parseInt(response.qty) || newQty;
            qtyElements.val(respQty);
            inputEls.val(respQty);
            visualEls.html(respQty);

            if (response.total_price !== undefined) $(".cart_total_amount").html(response.total_price);
            if (response.discount_price !== undefined) $(`.discount_price_of_${productId}`).html(response.discount_price);
            if (response.quantity_price !== undefined) $(`.quantity_price_of_${productId}`).html(response.quantity_price);
        },
        error: function (jqXHR) {
            console.error("Category update qty error:", jqXHR.responseText);
            toastr.error("Error updating quantity: " + (jqXHR.responseText || ''));

            // Revert all matched qty elements on error
            qtyElements.val(currentQty);
            inputEls.val(currentQty);
            visualEls.html(currentQty);
        }
    });
}

</script>