@php($overallRating = \App\CPU\ProductManager::get_overall_rating($product->reviews))
@php($is_mrp_strike=\App\CPU\Helpers::get_business_settings('save_discount_show_on_strike_mrp'))
@php($discount = json_decode($product->resolved_discount_json, true))
@php(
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
    })()
)
<style>
    .product {
        position: relative;
        padding-bottom: 60px; 
    }
    
    .product__cart-controls {
        position: absolute;
        bottom: 10px; 
        left: 0;
        right: 0;
        padding: 0 10px;
    }

</style>
<div class="product border rounded text-center d-flex flex-column gap-10" onclick="location.href='{{route('product',$product->slug)}}'">
    <!-- Product top -->
    <div class="product__top" style="--width: 100%; --height: 12.5rem">
        @if($discount['discount'] > 0)
            <span class="product__discount-badge">
                -@if ($discount['discount_type'] == 'percent')
                    {{round($discount['discount'], $web_config['decimal_point_settings'])}}%
                @elseif($discount['discount_type'] =='flat')
                    {{\App\CPU\Helpers::currency_converter($discount['discount'])}}
                @endif
            </span>
        @elseif($product->mrp_price && $product->mrp_price > $product->unit_price &&  $is_mrp_strike == 1)
            @php($discount_fianl = (($product->mrp_price - $product->unit_price) / $product->mrp_price) * 100)
            @php($discount_fianl = round($discount_fianl)) 
            @if($discount_fianl>0)
                <span class="product__discount-badge">-{{ $discount_fianl }}%</span>
             @endif
        @endif
        <div class="product__actions d-flex flex-column gap-2">
            @php($wishlist = count($product->wish_list)>0 ? 1 : 0)
            @php($compare_list = count($product->compare_list)>0 ? 1 : 0)
            <a onclick="addWishlist('{{$product['id']}}','{{route('store-wishlist')}}')"
               class="btn-wishlist stopPropagation add_to_wishlist cursor-pointer wishlist-{{$product['id']}} {{($wishlist == 1?'wishlist_icon_active':'')}}"
               title="{{translate('add_to_wishlist')}}">
                <i class="bi bi-heart"></i>
            </a>
            <a href="javascript:"
               class="btn-compare stopPropagation add_to_compare compare_list-{{$product['id']}} {{($compare_list == 1?'compare_list_icon_active':'')}}"
               onclick="addCompareList('{{$product['id']}}','{{route('store-compare-list')}}')"
               id="compare_list-{{$product['id']}}" title="Add to compare">
                <i class="bi bi-repeat"></i>
            </a>
            <a href="javascript:" class="btn-quickview stopPropagation"
               onclick="quickView('{{$product->id}}', '{{route('quick-view')}}')" title="{{translate('Quick_View')}}"
            >
                <i class="bi bi-eye"></i>
            </a>
        </div>

        <div class="product__thumbnail">
            <img src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$product['thumbnail']}}"
                 loading="lazy" class="img-fit dark-support rounded prod-category-img-small"
                 onerror="this.src='{{theme_asset('assets/img/image-place-holder.png')}}'" alt="{{ $product['name'] }}">
        </div>
    </div>

    <!-- Product Summery -->
    <div class="product__summary d-flex flex-column align-items-center gap-1 pb-3">
        <div class="d-flex gap-2 align-items-center">
            <span class="star-rating text-gold fs-12">
                @for ($i = 1; $i <= 5; $i++)
                    @if ($i <= (int)$overallRating[0])
                        <i class="bi bi-star-fill"></i>
                    @elseif ($overallRating[0] != 0 && $i <= (int)$overallRating[0] + 1.1 && $overallRating[0] == ((int)$overallRating[0]+.50))
                        <i class="bi bi-star-half"></i>
                    @else
                        <i class="bi bi-star"></i>
                    @endif
                @endfor
            </span>

            <span>({{$product->reviews_count}})</span>
        </div>

        <!--<div class="text-muted fs-12">-->
        <!--    @if($product->added_by=='seller')-->
        <!--        {{ isset($product->seller->shop->name) ? \Illuminate\Support\Str::limit($product->seller->shop->name, 20) : '' }}-->
        <!--    @elseif($product->added_by=='admin')-->
        <!--        {{$web_config['name']->value}}-->
        <!--    @endif-->
        <!--</div>-->

        <h6 class="product__title" style="--width: 80%">
            <a href="{{route('product',$product->slug)}}"
               class="text-capitalize">{{ Str::limit($product['name'], 30) }}</a>
        </h6>
        <h6 class="product__old-price">
            {{ isset($product['origin']) && !empty($product['origin']) ? $product['origin'] : "" }}
        </h6>
        <a href="{{route('product',$product->slug)}}">
            <div class="product__price d-flex flex-wrap column-gap-2">
                @if($discount['discount'] > 0)
                    <del class="product__old-price">{{\App\CPU\Helpers::currency_converter($product->unit_price)}}</del>
                @elseif($product->mrp_price && $product->mrp_price > $product->unit_price &&  $is_mrp_strike == 1)
                    <del class="product__old-price">{{\App\CPU\Helpers::currency_converter($product->mrp_price)}}</del>
                @endif
                <ins class="product__new-price">
                    {{\App\CPU\Helpers::currency_converter(
                        $product->unit_price-(\App\CPU\Helpers::get_product_discount($product,$product->unit_price))
                    )}}
                </ins>
            </div>
        </a>
        <div class="product__cart-controls text-center mt-2" id="small-cart-controls-{{ $product->id }}">
            <!-- Add Button -->
            <button type="button"
                    class="btn btn-sm btn-outline-primary w-100 small-add-to-cart"
                    onclick="smallShowQtyControls(event, {{ $product->id }})"
                    style="{{ $cartItem ? 'display:none !important;' : '' }}">
                Add
            </button>
        
            <!-- Qty Controls -->
            <div class="qty-controls d-flex align-items-center justify-content-center mt-2"
                 id="small-qty-controls-{{ $product->id }}"
                 style="{{ $cartItem ? '' : 'display:none !important;' }}"
                 data-cart-key="{{ $cartItem['id'] ?? $cartItem->id ?? '' }}">
        
                <button class="btn btn-sm btn-outline-danger"
                        onclick="updateCartQtySmallCard(event, {{ $product->id }}, -1, 'minus')">
                    –
                </button>
        
                <input type="text"
                       id="small-cart-qty-{{ $product->id }}"
                       value="{{ $cartItem['quantity'] ?? $cartItem->quantity ?? ($product->minimum_order_qty ?? 1) }}"
                       min="{{ $product->minimum_order_qty ?? 1 }}"
                       max="{{ $product->product_type === 'physical' ? $product->current_stock : 100 }}"
                       class="quantity__qty"
                       style="width: 60px;"
                       readonly>
        
                <button class="btn btn-sm btn-outline-success"
                        onclick="updateCartQtySmallCard(event, {{ $product->id }}, 1, 'plus')">
                    +
                </button>
            </div>
        </div>
    </div>
</div>
<script>
function smallShowQtyControls(e, productId) {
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
                        // Hide Add button & show qty controls for small card
                        const smallAddButton = document.querySelector(`#small-cart-controls-${productId} .small-add-to-cart`);
                        const smallQtyControls = document.getElementById(`small-qty-controls-${productId}`);

                        if (smallAddButton) {
                            smallAddButton.style.setProperty('display', 'none', 'important');
                        }
                        if (smallQtyControls) {
                            smallQtyControls.style.setProperty('display', 'flex', 'important');
                            smallQtyControls.dataset.cartKey = response.cart_key;
                        }

                        // Set qty in all places
                        $(`#small-cart-qty-${productId}`).val(1);
                        $(`.cart_quantity_of_${productId}`).val(1); // dropdown input
                        $(`.cart_quantity_${productId}`).html(1);   // dropdown visual

                        updateNavCart();
                        toastr.success("An item has been added to your Cart Successfully.", {
                            CloseButton: true,
                            ProgressBar: true,
                            timeOut: 3000
                        });
                    } else {
                        toastr.warning(response.message, {
                            CloseButton: true,
                            ProgressBar: true,
                            timeOut: 3000
                        });
                    }
                },
                error: function () {
                    toastr.error("Error while adding to cart.");
                }
            });
        },
        error: function () {
            toastr.error("Error checking product variation.");
        }
    });
}

function updateCartQtySmallCard(e, productId, change, eventType) {
    if (e) e.stopPropagation();

    const qtyInput = $(`#small-cart-qty-${productId}`);
    const inputEl = $(`.cart_quantity_of_${productId}`); // dropdown input
    const visualEl = $(`.cart_quantity_${productId}`);   // dropdown visual
    const minQty = parseInt(qtyInput.attr('min')) || 1;
    const smallQtyControls = document.getElementById(`small-qty-controls-${productId}`);
    const cartKey = smallQtyControls ? smallQtyControls.dataset.cartKey : null;

    if (!cartKey) {
        toastr.error("Cart item not found. Please try adding again.");
        return;
    }

    let currentQty = parseInt(qtyInput.val()) || 1;
    let newQty = currentQty + (parseInt(change) || 0);

    const token = "{{ csrf_token() }}";
    const remove_url = "{{ route('cart.remove') }}";
    const update_quantity_url = "{{ route('cart.updateQuantity.guest') }}";

    // Removing item
    if ((currentQty === minQty && eventType === 'minus') || newQty <= 0) {
        $.ajax({
            url: remove_url,
            type: 'POST',
            data: { _token: token, key: cartKey },
            success: function (response) {
                console.log("Small card remove response:", response);

                const offlineSuccess = Array.isArray(response[0]);
                const hasMsg = response.message !== undefined && response.message !== null;

                if (offlineSuccess || hasMsg) {
                    updateNavCart();
                    toastr.info(response.message || "Removed from cart", { CloseButton: true, ProgressBar: true });

                    const smallAddButton = document.querySelector(`#small-cart-controls-${productId} .small-add-to-cart`);
                    if (smallAddButton) {
                        smallAddButton.style.setProperty('display', 'block', 'important');
                    }
                    if (smallQtyControls) {
                        smallQtyControls.style.setProperty('display', 'none', 'important');
                        delete smallQtyControls.dataset.cartKey;
                    }

                    // Reset qty in all places
                    qtyInput.val(minQty);
                    if (inputEl.length) inputEl.val(minQty);
                    if (visualEl.length) visualEl.html(minQty);
                } else {
                    toastr.error(response.message || "Failed to remove from cart");
                }
            },
            error: function () {
                toastr.error("Error removing from cart.");
            }
        });
        return;
    }

    // Optimistic UI update
    qtyInput.val(newQty);
    if (inputEl.length) inputEl.val(newQty);
    if (visualEl.length) visualEl.html(newQty);

    $.ajax({
        url: update_quantity_url,
        type: 'POST',
        data: { _token: token, key: cartKey, product_id: productId, quantity: newQty },
        success: function (response) {
            console.log("Small card update qty response:", response);
            if (response.status == 1) {
                updateNavCart();
                if (newQty > currentQty) {
                    toastr.success("Qty of this item has been increased.", { CloseButton: true, ProgressBar: true });
                } else {
                    toastr.info("Qty of this item has been reduced.", { CloseButton: true, ProgressBar: true });
                }
            } else {
                toastr.error(response.message || "Failed to update quantity");
                qtyInput.val(currentQty);
                if (inputEl.length) inputEl.val(currentQty);
                if (visualEl.length) visualEl.html(currentQty);
                return;
            }

            // Authoritative sync from server
            const respQty = parseInt(response.qty) || newQty;
            qtyInput.val(respQty);
            if (inputEl.length) inputEl.val(respQty);
            if (visualEl.length) visualEl.html(respQty);

            if (response.total_price !== undefined) $(".cart_total_amount").html(response.total_price);
            if (response.discount_price !== undefined) $(`.discount_price_of_${productId}`).html(response.discount_price);
            if (response.quantity_price !== undefined) $(`.quantity_price_of_${productId}`).html(response.quantity_price);
        },
        error: function () {
            toastr.error("Error updating quantity.");
            qtyInput.val(currentQty);
            if (inputEl.length) inputEl.val(currentQty);
            if (visualEl.length) visualEl.html(currentQty);
        }
    });
}
</script>
