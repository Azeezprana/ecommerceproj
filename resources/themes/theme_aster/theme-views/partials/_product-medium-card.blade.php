@php($overallRating = $product->reviews ? \App\CPU\ProductManager::get_overall_rating($product->reviews) : 0)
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

<!-- Single Product -->
<div class="product d-flex flex-column gap-10" onclick="location.href='{{route('product',$product->slug)}}'">
    <!-- Product top -->
    <div class="product__top border rounded">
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
            @php($discount = round($discount_fianl)) 
            @if($discount_fianl>0)
                <span class="product__discount-badge">    
                        -{{ $discount_fianl }}%
                </span>
             @endif
        @endif

        @php($wishlist = count($product->wish_list)>0 ? 1 : 0)
        @php($compare_list = count($product->compare_list)>0 ? 1 : 0)
        <div class="product__actions d-flex flex-column gap-2">
            <a href="javascript:" onclick="addWishlist('{{$product['id']}}','{{route('store-wishlist')}}')"
               id="wishlist-{{$product['id']}}"
               class="btn-wishlist stopPropagation add_to_wishlist wishlist-{{$product['id']}} {{($wishlist == 1?'wishlist_icon_active':'')}}"
               title="{{ translate('add_to_wishlist') }}">
                <i class="bi bi-heart"></i>
            </a>
            <a href="javascript:"
               class="btn-compare stopPropagation add_to_compare compare_list-{{$product['id']}} {{($compare_list == 1?'compare_list_icon_active':'')}}"
               title="{{ translate('add_to_compare') }}"
               onclick="addCompareList('{{$product['id']}}','{{route('store-compare-list')}}')"
               id="compare_list-{{$product['id']}}">
                <i class="bi bi-repeat"></i>
            </a>
            <a href="javascript:" onclick="quickView('{{$product->id}}', '{{route('quick-view')}}')"
               class="btn-quickview stopPropagation" title="{{ translate('quick_view') }}">
                <i class="bi bi-eye"></i>
            </a>
        </div>

        <div>
            <img src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$product['thumbnail']}}"
                 onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                 loading="lazy" class="img-fit dark-support rounded" alt="">
        </div>
    </div>

    <!-- Product Summery -->
    <div class="product__summary d-flex flex-column gap-1 cursor-pointer">
        <div class="d-flex gap-2 align-items-center">
            <div class="star-rating text-gold fs-12">
                @for ($i = 1; $i <= 5; $i++)
                    @if ($i <= (int)$overallRating[0])
                        <i class="bi bi-star-fill"></i>
                    @elseif ($overallRating[0] != 0 && $i <= (int)$overallRating[0] + 1.1)
                        <i class="bi bi-star-half"></i>
                    @else
                        <i class="bi bi-star"></i>
                    @endif
                @endfor
            </div>
            <span>( {{$product->reviews->count()}} )</span>
        </div>

        <!--<div class="text-muted fs-12">-->
        <!--    @if($product->added_by=='seller')-->
        <!--        {{ isset($product->seller->shop->name) ? \Illuminate\Support\Str::limit($product->seller->shop->name, 20) : '' }}-->
        <!--    @elseif($product->added_by=='admin')-->
        <!--        {{$web_config['name']->value}}-->
        <!--    @endif-->
        <!--</div>-->
        
        <h6 class="product__title" style="--width: 80%">
          {{ \Illuminate\Support\Str::limit($product['name'], 50) }}
        </h6>
        <h6 class="product__old-price">
            {{ isset($product['origin']) && !empty($product['origin']) ? $product['origin'] : "" }}
        </h6>
        <div class="product__price d-flex flex-wrap column-gap-2">
            @if($discount['discount'] > 0)
                <del class="product__old-price">{{\App\CPU\Helpers::currency_converter($product->unit_price)}}</del>
            @elseif($product->mrp_price && $product->mrp_price > $product->unit_price &&  $is_mrp_strike == 1)
                <del class="product__old-price">{{\App\CPU\Helpers::currency_converter($product->mrp_price)}}</del>
            @endif
            <ins class="product__new-price">
                {{\App\CPU\Helpers::currency_converter($product->unit_price-\App\CPU\Helpers::get_product_discount($product,$product->unit_price))}}
            </ins>
        </div>
        <div class="product__cart-controls text-center mt-2" id="category-cart-controls-{{ $product->id }}">
            <!-- Add Button -->
            <?php
                $maxOrderQty = json_decode($product->resolved_discount_json)->max_order_qty ?? 0;
                $isLoggedIn = auth('customer')->id() ? 1 : 0;
            ?>
           
            <!-- Add Button -->
            <button type="button"
                    class="btn btn-sm btn-outline-primary w-100 category-add-to-cart"
                   onclick="categoryShowQtyControls(event, {{ $product->id }}, {{ $maxOrderQty }}, {{ $isLoggedIn }})"
                    style="{{ $cartItem ? 'display:none !important;' : '' }}">
                Add
            </button>
        
            <!-- Qty Controls -->
            <div class="qty-controls d-flex align-items-center justify-content-center mt-2"
                 id="category-qty-controls-{{ $product->id }}"
                 style="{{ $cartItem ? '' : 'display:none !important;' }}"
                 data-cart-key="{{ $cartItem['id'] ?? $cartItem->id ?? '' }}">
        
                <button class="btn btn-sm btn-outline-danger"
                        onclick="categoryUpdateCartQty(event, {{ $product->id }}, -1, 'minus')">
                    –
                </button>
        
                <input type="text"
                       id="category-cart-qty-{{ $product->id }}"
                       value="{{ $cartItem['quantity'] ?? $cartItem->quantity ?? ($product->minimum_order_qty ?? 1) }}"
                       min="{{ $product->minimum_order_qty ?? 1 }}"
                       max="{{ $product->product_type === 'physical' ? $product->current_stock : 100 }}"
                       class="quantity__qty"
                       style="width: 60px;"
                       readonly>
        
                <button class="btn btn-sm btn-outline-success"
                        onclick="categoryUpdateCartQty(event, {{ $product->id }}, 1, 'plus')">
                    +
                </button>
            </div>
        </div>
    </div>
</div>
