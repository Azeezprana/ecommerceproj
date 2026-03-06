<div class="dropdown">
    <a href="{{route('shop-cart')}}" class="position-relative" data-bs-toggle="dropdown" data-bs-auto-close="outside"
        aria-expanded="false">
        @php($cart=\App\CPU\CartManager::get_cart())
        <i class="bi bi-basket2 fs-18"></i>
        <span class="count">{{$cart->count()}}</span>
    </a>
    <?php
        $self_pickup = \App\CPU\Helpers::get_business_settings('self_pickup');
        $currentTime = date('Y-m-d H:i:s');
        $grand_total = \App\CPU\CartManager::cart_grand_total_without_shipping_cost();
        $orders =\App\Model\Order::where('customer_id',auth('customer')->id())->whereNotNull('order_value_promo_id')->whereNotNull('order_promo_value')->get();
        $usedPromoCounts = $orders->groupBy(function ($order) {
            return $order->order_value_promo_id . '_' . $order->order_promo_value;
        })->map->count();
        $promos = \App\Model\OrderValuePromo::where('status',1)->where('start_time', '<=', $currentTime)->where('end_time', '>=', $currentTime)->orderBy('order_value','asc')->get();
        
        $filteredPromos = $promos->filter(function ($promo) use ($usedPromoCounts) {
            $key = $promo->id . '_' . $promo->order_value;
            $usedCount = $usedPromoCounts->get($key, 0);
            return $usedCount < $promo->order_limit;
        })->values();
        foreach ($filteredPromos as $promo) {
            $product_ids = json_decode($promo->product_id, true);
    
            $promo->products = is_array($product_ids) && !empty($product_ids)
                ? App\Model\Product::whereIn('id', $product_ids)->get()
                : collect(); // empty collection if no products
        }
    ?>

    <ul class="dropdown-menu dropdown-menu-end scrollY-60" style="--bs-dropdown-min-width: 22.5rem">
        @if($cart->count() > 0)
        @php($sub_total=0)
        @php($total_tax=0)
        @if($filteredPromos->isNotEmpty())
        <li>
            <div class="promo-container">
                <?php
                    $maxPromo = $filteredPromos->filter(fn($promo) => $grand_total >= $promo->order_value)->last();
                    $nextPromo = $filteredPromos->filter(fn($promo) => $grand_total < $promo->order_value)->first();
                ?>
        
                @if($nextPromo)
                    <h4 style="margin: 0; font-weight: bold;">
                        🎁 Shop {{ $nextPromo->order_value }} and Get {{ $nextPromo->products->count() }} Gift{{ $nextPromo->products->count() > 1 ? 's' : '' }}!
                    </h4>
                @endif
                <br/>
                <div class="promo-progress">
                    @foreach($filteredPromos as $promo)
                        <?php
                            $active = $grand_total >= $promo->order_value;
                            $isCurrentMilestone = $maxPromo && $maxPromo->id === $promo->id;
                        ?>
                        <div class="promo-step">
                            <div class="promo-icon-wrapper {{ $active ? 'active' : '' }}">
                                <i class="bi bi-gift"></i>
                                @if($isCurrentMilestone)
                                    <i class="fa fa-check-circle promo-check"></i>
                                @endif
                            </div>
                            <div style="margin-top: 5px; font-size: 14px;">
                                {{ $promo->products->count() }} Gift{{ $promo->products->count() > 1 ? 's' : '' }}
                            </div>
                        </div>
                    @endforeach
                </div>
        
                @if($maxPromo && $maxPromo->products->count())
                   <div style="margin-top: 10px;">
                        <h5 style="margin-bottom: 8px; font-size: 14px;">🎁 Your Free Products:</h5>
                    
                        <div class="free-products-container" style="
                            display: flex;
                            flex-wrap: wrap;
                            gap: 10px;
                        ">
                            @foreach($maxPromo->products as $product)
                                <div class="free-product-card" style="
                                    display: flex;
                                    align-items: center;
                                    padding: 10px;
                                    border: 1px solid #e0e0e0;
                                    border-radius: 8px;
                                    background-color: #ffffff;
                                    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
                                    transition: transform 0.2s ease;
                                    flex: 1 1 calc(33.333% - 10px); /* 3 per row with gap */
                                    box-sizing: border-box;
                                    min-width: 220px;
                                    max-width: 100%;
                                " onmouseover="this.style.transform='scale(1.02)'" onmouseout="this.style.transform='scale(1)'">
                                
                                    <img 
                                        onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'" 
                                        src="{{ \App\CPU\ProductManager::product_image_path('thumbnail') }}/{{ $product['thumbnail'] }}" 
                                        class="dark-support img-fit"
                                        alt="{{ $product->name }}" 
                                        style="width: 48px; height: 48px; object-fit: cover; border-radius: 6px; margin-right: 10px;">
                                    
                                    <div style="font-size: 12px; line-height: 1.3; color: #333;">
                                        <div style="
                                            font-weight: 600;
                                            white-space: nowrap;
                                            overflow: hidden;
                                            text-overflow: ellipsis;
                                            max-width: 160px;
                                        " title="{{ $product->name }}">
                                            {{ $product->name }}
                                        </div>
                                        <div style="color: #666;">Qty: {{ $maxPromo->quantity }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
        
        
        
        
        
                @endif
            </div>
           
        </li>
         @endif
        @foreach($cart as  $cartItem)
        @php($product=\App\Model\Product::active()->find($cartItem['product_id']))
        <li>
            <div class="media gap-3">
                <div class="avatar avatar-xxl">
                    <img
                    src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$cartItem['thumbnail']}}"
                    onerror="this.src='{{theme_asset('assets/img/image-place-holder.png')}}'"
                     loading="lazy" alt="Product" class="img-fit dark-support rounded img-fluid overflow-hidden" />
                </div>
                <div class="media-body">
                    <h6 class="mb-2">
                        <a href="{{route('product',$cartItem['slug'])}}">{{Str::limit($cartItem['name'],30)}}</a>
                    </h6>
                    <div class="d-flex gap-3 justify-content-between align-items-end">
                        <div class="d-flex flex-column gap-1">
                            <div class="fs-12"><span class="cart_quantity_{{ $cartItem['id'] }}">{{$cartItem['quantity']}}</span> × {{\App\CPU\Helpers::currency_converter(($cartItem['price']-$cartItem['discount']))}}</div>
                            <div class="product__price d-flex flex-wrap gap-2">
                                <del class="product__old-price quantity_price_of_{{ $cartItem['id'] }}">{{\App\CPU\Helpers::currency_converter($cartItem['price']*$cartItem['quantity'])}}</del>
                                <ins class="product__new-price discount_price_of_{{ $cartItem['id'] }}">{{\App\CPU\Helpers::currency_converter(($cartItem['price']-$cartItem['discount'])*(int)$cartItem['quantity'])}}</ins>
                            </div>
                        </div>

                        <!-- Quantity -->
                        <div class="quantity">
                            <span class="quantity__minus cart_quantity__minus{{ $cartItem['id'] }}"  onclick="updateCartQuantity('{{ $cartItem['id'] }}','{{ $cartItem['product_id'] }}', '-1', 'minus')">
                                <i class="{{ $cartItem['quantity'] == ($product ? $product->minimum_order_qty : 1) ? 'bi bi-trash3-fill text-danger fs-10' : 'bi bi-dash' }}"></i>
                            </span>
                            <input type="text" class="quantity__qty cart_quantity_of_{{ $cartItem['id'] }}" data-min="{{ $product ? $product->minimum_order_qty : 1 }}" value="{{$cartItem['quantity']}}"
                            onchange="updateCartQuantity('{{ $cartItem['id'] }}','{{ $cartItem['product_id'] }}', '0')">
                            <span class="quantity__plus" onclick="updateCartQuantity('{{ $cartItem['id'] }}','{{ $cartItem['product_id'] }}', '1')">
                                <i class="bi bi-plus"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </li>
        @php($sub_total+=($cartItem['price']-$cartItem['discount'])*(int)$cartItem['quantity'])
        @php($total_tax+=$cartItem['tax']*(int)$cartItem['quantity'])
        @endforeach

        <li>
            <div class="flex-between-gap-3 pt-2 pb-4">
                <h6>{{translate('total')}}</h6>
                <h3 class="text-primary cart_total_amount">{{\App\CPU\Helpers::currency_converter($sub_total)}}</h3>
            </div>
            <div class="d-flex gap-3">
                @if(auth('customer')->check())
                    <a href="{{route('shop-cart')}}" class="btn btn-outline-primary btn-block">{{translate('view_cart')}}</a>
                    @if($self_pickup !=1)
                    <a href="{{route('checkout-details')}}" class="btn btn-primary btn-block">{{translate('go_to_checkout')}}</a>
                    @endif
                @else
                    <button class="btn btn-outline-primary btn-block" data-bs-toggle="modal" data-bs-target="#loginModal">{{translate('view_cart')}}</button>
                    <button class="btn btn-primary btn-block" data-bs-toggle="modal" data-bs-target="#loginModal">{{translate('go_to_checkout')}}</button>
                @endif
            </div>
        </li>
        @else
            <div class="widget-cart-item">
                <h6 class="text-danger text-center m-0 p-2"><i
                        class="fa fa-cart-arrow-down"></i> {{translate('empty_Cart')}}
                </h6>
            </div>
        @endif
    </ul>
</div>
