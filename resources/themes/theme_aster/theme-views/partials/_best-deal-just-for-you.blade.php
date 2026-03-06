
@php($is_mrp_strike=\App\CPU\Helpers::get_business_settings('save_discount_show_on_strike_mrp'))
<section>
    <div class="container mb-2">
        <div class="row g-3">
            @if(isset($deal_of_the_day->product))
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="p-30">
                            @php($overall_rating = \App\CPU\ProductManager::get_overall_rating($deal_of_the_day->product->reviews))
            
                            <div class="today-best-deal d-flex justify-content-between gap-2 gap-sm-3">
                                <div class="d-flex flex-column gap-1">
            
                                    <div class="mb-3 mb-sm-4">
                                        <div class="sub-title text-muted mb-1">{{ translate('Don’t_Miss_the_Chance') }} !</div>
                                        <h2 class="title text-primary fw-extra-bold">{{ translate('Today’s_Best_Deal') }}</h2>
                                    </div>
            
                                    <div class="mb-3 mb-sm-4 d-flex flex-column gap-1">
                                        <h6 class="text-capitalize">{{ Str::limit($deal_of_the_day->product->name, 50) }}</h6>
            
                                        <h6 class="product__old-price">
                                            {{ $deal_of_the_day->product->origin ?? '' }}
                                        </h6>
            
                                        <div class="d-flex gap-2 align-items-center">
                                            <div class="star-rating text-gold fs-12">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    @if ($i <= $overall_rating[0])
                                                        <i class="bi bi-star-fill"></i>
                                                    @elseif ($overall_rating[0] != 0 && $i <= $overall_rating[0] + 1.1)
                                                        <i class="bi bi-star-half"></i>
                                                    @else
                                                        <i class="bi bi-star"></i>
                                                    @endif
                                                @endfor
                                            </div>
                                            <span>({{ $deal_of_the_day->product->reviews->count() }})</span>
                                        </div>
            
                                        <h6 class="product__title" style="--width: 80%">
                                            <a href="{{ route('product', $deal_of_the_day->product->slug) }}" class="text-capitalize">
                                                {{ Str::limit($deal_of_the_day->product->name, 30) }}
                                            </a>
                                        </h6>
            
                                        <h6 class="product__old-price">
                                            {{ $deal_of_the_day->product->origin ?? '' }}
                                        </h6>
            
                                        <a href="{{ route('product', $deal_of_the_day->product->slug) }}">
                                            <div class="product__price d-flex flex-wrap column-gap-2">
                                                <ins class="product__new-price">
                                                    {{
                                                        \App\CPU\Helpers::currency_converter(
                                                            $deal_of_the_day->product->unit_price -
                                                            \App\CPU\Helpers::get_product_discount(
                                                                $deal_of_the_day->product,
                                                                $deal_of_the_day->product->unit_price
                                                            )
                                                        )
                                                    }}
                                                </ins>
                                            </div>
                                        </a>
                                    </div>
            
                                    <div class="d-flex">
                                        <a href="{{ route('product', $deal_of_the_day->product->slug) }}"
                                           class="btn btn-primary">{{ translate('Buy_Now') }}</a>
                                    </div>
            
                                </div>
            
                                <div class="text-center">
                                    <img width="309"
                                         src="{{ \App\CPU\ProductManager::product_image_path('thumbnail') }}/{{ $deal_of_the_day->product->thumbnail }}"
                                         alt=""
                                         onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                         class="dark-support rounded">
                                </div>
                            </div>
            
                        </div>
                    </div>
                </div>
            @endif


            <div class="{{isset($deal_of_the_day->product) ? 'col-lg-6':'col-lg-12' }}">
                <div class="card h-100">
                    <div class="p-30">
                        <div class="bottom-border d-flex flex-wrap justify-content-between gap-3 pb-2 align-items-center">
                            <h3 class="mb-1 text-uppercase"><span>{{translate('just')}}</span> {{translate('for_you')}}</h3>

                        </div>
                        <div class="just-for-you-grid {{ isset($deal_of_the_day->product) ? 'with-deal' : 'no-deal' }}">

                            @foreach($just_for_you as $key=>$product)
                            <?php
                                $discount = json_decode($product->resolved_discount_json, true);
                            
                                // cartItem logic unchanged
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
                            
                                $overall_rating = \App\CPU\ProductManager::get_overall_rating($product->reviews);
                                $ratingValue  = isset($overall_rating[0]) ? number_format($overall_rating[0], 1) : '0.0';
                                $reviewsCount = $product->reviews->count();
                            
                                $isLoggedIn   = auth('customer')->id() ? 1 : 0;
                                $packText     = isset($product['origin']) && !empty($product['origin']) ? $product['origin'] : '1 pack';
                            
                                $maxOrderQty  = json_decode($product->resolved_discount_json)->max_order_qty ?? 0;
                                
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
                            
                            @if($key >= 6)
                                @break
                            @endif
                           
                            <div class="product-card category-card"
                                 onclick="location.href='{{ route('product',$product->slug) }}'">
                            
                                {{-- IMAGE + BADGES + WISHLIST --}}
                                <div class="product-card__image-wrapper">
                            
                                    {{-- Flash deal badge (optional, if you use it) --}}
                                    @if(isset($product->flash_deal_status) && $product->flash_deal_status == 1)
                                        <div class="product__power-badge">
                                            <img src="{{ theme_asset('assets/img/svg/power.svg') }}" alt="" class="svg text-white">
                                        </div>
                                    @endif
                                    
                                    <?php
                                        // Final selling price (customer price > unit price)
                                        $sellingPrice = $product->final_price ?? $product->unit_price;
                                    
                                        // MRP (may be null for non-India)
                                        $mrp = $product->mrp_price ?? null;
                                    ?>
                                    
                                    {{-- Discount pill (same logic as category card) --}}
                                    @if($discount['discount'] > 0)
                                        <span class="product-card__discount-pill">
                                            @if ($discount['discount_type'] == 'percent')
                                                {{ round($discount['discount'], $decimal_point_settings ?? 0) }}% OFF
                                            @else
                                                {{ \App\CPU\Helpers::currency_converter($discount['discount']) }} OFF
                                            @endif
                                        </span>
                                    @elseif(!empty($mrp) && $mrp > $sellingPrice && ($is_mrp_strike ?? 0) == 1)
                                        @php($discount_fianl = (($mrp - $sellingPrice) / $mrp) * 100)
                                        @php($discount_percent = round($discount_fianl))
                                        @if($discount_percent > 0)
                                            <span class="product-card__discount-pill">
                                                {{ $discount_percent }}% OFF
                                            </span>
                                        @endif
                                    @endif
                            
                                    {{-- Wishlist icon (same as category card) --}}
                                    @php($wishlist = count($product->wish_list) > 0 ? 1 : 0)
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
                                    <img src="{{ \App\CPU\ProductManager::product_image_path('thumbnail') }}/{{ $product['thumbnail'] }}"
                                         onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                         class="product-card__image prod-category-img"
                                         loading="lazy"
                                         alt="{{ $product['name'] }}">
                            
                                    {{-- Sold out overlay (optional, like category) --}}
                                    @if(($product['product_type'] ?? 'physical') == 'physical' && ($product['current_stock'] ?? 0) < 1)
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
                                            @elseif(!empty($mrp) && $mrp > $sellingPrice && ($is_mrp_strike ?? 0) == 1)
                                                <div class="product-card__price-old">
                                                    {{ \App\CPU\Helpers::currency_converter($mrp) }}
                                                </div>
                                            @endif
                                        </div>
                            
                                        <div class="product-card__action" id="category-cart-controls-{{ $product->id }}">
                                            {{-- ADD Button --}}
                                            <button type="button"
                                                    class="product-card__add-btn category-add-to-cart"
                                                    onclick="categoryShowQtyControls(event, {{ $product->id }}, {{ $maxOrderQty }}, {{ $isLoggedIn }})"
                                                    style="{{ $btnStyle ?? '' }} {{ $cartItem ? 'display:none !important;' : '' }}">
                                                {{ $buttonText }}
                                            </button>
                            
                                            {{-- QTY CONTROLS --}}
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
                            
                                    {{-- NAME + PACK + RATING (exact same layout as category card) --}}
                                    <div class="product-info">
                                        <div class="product-name">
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
                                        @if(\App\CPU\Helpers::get_business_settings('review_option_disable') == 0)
                                        <div class="product-card__rating-row">
                                            <span class="product-card__rating-count">
                                                <i class="bi bi-star-fill rating-star"></i> {{ $ratingValue }}
                                            </span>
                                            <span class="product-card__rating-count">
                                                ({{ $reviewsCount }})
                                            </span>
                                        </div>
                                        @endif
                                    </div>
                            
                                </div>
                            </div>
                            
                            @endforeach
                            
                            </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<script>
function categoryShowQtyControls(e, productId) {
    if (e) e.stopPropagation();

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