@php
    $branch_id = session()->get('branch_id') ?? 1;
    $currentTime = date('Y-m-d H:i:s');
    $shippingMethod = \App\CPU\Helpers::get_business_settings('shipping_method');
    $cart = \App\Model\Cart::where(['customer_id' => auth('customer')->id()])->get()->groupBy('cart_group_id');
    $timeSlotActive = \App\CPU\Helpers::get_business_settings('delivery_time_slot_restriction');
    $self_shipping_type = optional(optional($cart)->first())->self_shipping_type ?? null;
    $time_slots = \App\Model\TimeSlot::active()->whereNull('area')->where('branch_id', $branch_id)->where('time_slot_type',$self_shipping_type == 'self_pickup' ? 'self_pickup' : 'customer')->orderBy('start_time', 'asc')->get();
    $area_wise_time_slots = \App\CPU\Helpers::get_business_settings('area_wise_time_slots');
    
    $self_pickup = \App\CPU\Helpers::get_business_settings('self_pickup');
    $free_shipping_limit_cost = \App\CPU\CartManager::get_free_delivery_order_amount();
    if ($free_shipping_limit_cost === null || $free_shipping_limit_cost === 0) {
        $free_shipping_limit_cost = \App\CPU\Helpers::get_business_settings('free_delivery_order_amount') ?? 0;
    }
    $grand_total = \App\CPU\CartManager::cart_grand_total_without_shipping_cost();
    $total_amount = \App\CPU\BackEndHelper::usd_to_currency($grand_total - (session()->has('coupon_discount') ? session('coupon_discount') : 0));
    $radius_based_delivery_status = \App\CPU\Helpers::get_business_settings('radius_based_delivery_status');
    $free_product_delete_icon = App\CPU\Helpers::get_business_settings('free_product_delete_icon') ?? 0;
    $promo_id = 0;
    $expressSettings = \App\CPU\CartManager::get_express_delivery();

    $express_delivery = $expressSettings['express_delivery'];
    $express_delivery_amount = $expressSettings['express_delivery_amount'];
    $delivery_order_timeline_in_minutes = $expressSettings['delivery_order_timeline_in_minutes'];
    $express_order_start_time = $expressSettings['express_order_start_time'];
    $express_order_end_time = $expressSettings['express_order_end_time'];

    $currentexpressTime = \Carbon\Carbon::now()->format('H:i');
    $isExpressAvailable = $currentexpressTime >= $express_order_start_time && $currentexpressTime <= $express_order_end_time;
    $is_mrp_strike=\App\CPU\Helpers::get_business_settings('save_discount_show_on_strike_mrp') ?? 0;
@endphp
<div class="container">
    <h4 class="text-center mb-3">{{ translate('Cart_List') }}</h4>
    <form action="#">
        <div class="row gy-3">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-center mb-30">
                            <ul class="cart-step-list">
                                <li class="current"><span><i class="bi bi-check2"></i></span> {{ translate('cart') }}</li>
                                <li><span><i class="bi bi-check2"></i></span> {{ translate('Shopping_Details') }}</li>
                                <li><span><i class="bi bi-check2"></i></span> {{ translate('payment') }}</li>
                            </ul>
                        </div>
                        @php
                            $currentTimeOVP = date('Y-m-d H:i:s');
                            $orders =\App\Model\Order::where('customer_id',auth('customer')->id())->whereNotNull('order_value_promo_id')->whereNotNull('order_promo_value')->get();
                            $deletedProducts = [];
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
                                
                                if (auth('customer')->check()) {
                                    $deletedProducts[] = DB::table('deleted_free_products')
                                        ->where('customer_id', auth('customer')->id())
                                        ->where('promo_id', $promo->id)
                                        ->whereNull('order_id')
                                        ->whereIn('product_id', $product_ids)
                                        ->pluck('product_id')
                                        ->toArray();
                                    $deletedProducts = Illuminate\Support\Arr::flatten($deletedProducts);
                                }
                                
                                $promo->products = is_array($product_ids) && !empty($product_ids)
                                    ? App\Model\Product::whereIn('id', $product_ids)->get()
                                    : collect(); // empty collection if no products
                            }
                         @endphp
                         @if($filteredPromos->isNotEmpty())
                            <div class="promo-container">
                                @php
                                    $maxPromo = $filteredPromos->filter(fn($promo) => $total_amount >= $promo->order_value)->last();
                                    $nextPromo = $filteredPromos->filter(fn($promo) => $total_amount < $promo->order_value)->first();
                                @endphp
                        
                                @if($nextPromo)
                                    <h4 style="margin: 0; font-weight: bold;">
                                        🎁 Shop {{ $nextPromo->order_value }} and Get {{ $nextPromo->products->count() }} Gift{{ $nextPromo->products->count() > 1 ? 's' : '' }}!
                                    </h4>
                                @endif
                                <br/>
                                <div class="promo-progress">
                                    @foreach($filteredPromos as $promo)
                                        @php
                                            $active = $total_amount >= $promo->order_value;
                                            $isCurrentMilestone = $maxPromo && $maxPromo->id === $promo->id;
                                        @endphp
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
                                        @if(count($deletedProducts) >0 && (count($deletedProducts) == $maxPromo->products->count() || count($deletedProducts) < $maxPromo->products->count()))
                                            <div class="alert alert-warning p-2 rounded mb-2" style="font-size: 13px;">
                                                ⚠️ Note: You have removed some free products.  
                                                If you want to add them back, please do so before proceeding to the next step.
                                            </div>
                                        @endif
                                        
                                        
                                        @if(count($deletedProducts) < $maxPromo->products->count())
                                            <h5 class="mb-2" style="font-size: 14px;">
                                                🎁 Your Free Products:
                                            </h5>
                                        @endif
                                    
                                        <div class="free-products-container" style="
                                            display: flex;
                                            flex-wrap: wrap;
                                            gap: 10px;
                                        ">
                                            @foreach($maxPromo->products as $product)
                                                @if(!in_array($product->id, $deletedProducts))
                                                    <div id="free-product-card-{{ $product->id }}" class="free-product-card" style="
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
                                                        @if($free_product_delete_icon == 1)
                                                        <!-- Delete Icon Button -->
                                                        <span onclick="remove_free_product('{{ $product->id }}', '{{ $maxPromo->id }}', '{{ route('cart.delelte-free-product') }}')" 
                                                              style="cursor: pointer; display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border: 1px solid #ccc; border-radius: 6px; transition: all 0.2s ease;    margin-inline-start: auto;"
                                                              onmouseover="this.style.backgroundColor='#ffe5e5'; this.style.borderColor='#ff4d4f';"
                                                              onmouseout="this.style.backgroundColor=''; this.style.borderColor='#ccc';"
                                                              title="Remove">
                                                            <i class="bi bi-trash3-fill text-danger"></i>
                                                        </span>
                                                        @endif
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>

            
            
            
            
                                @endif
                            </div>
                        @endif
                        @if(count($cart)==0)
                            @php $physical_product = false; @endphp
                        @endif

                        @foreach($cart as $group_key=>$group)
                            @php
                                $physical_product = false;
                                foreach ($group as $row) {
                                    if ($row->product_type == 'physical') {
                                        $physical_product = true;
                                    }
                                }
                            @endphp

                            @foreach($group as $cart_key=>$cartItem)
                                    @php
                                        // Calculate totals
                                        $mrp_total = $cartItem['mrp_price'] * $cartItem['quantity'];
                                        $price_total = $cartItem['price'] * $cartItem['quantity'];
                        
                                        // Determine discount percent and saved amount
                                        if (!empty($cartItem['discount']) && $cartItem['discount'] > 0) {
                                            // Price-based discount
                                            $discount_percent = round(($cartItem['discount'] / $cartItem['price']) * 100);
                                            $saved_amount = $cartItem['discount'] * $cartItem['quantity'];
                                        } elseif ($cartItem['mrp_price'] && $cartItem['mrp_price'] > $cartItem['price'] && $is_mrp_strike == 1) {
                                            // MRP-based discount
                                            $discount_percent = round((($cartItem['mrp_price'] - $cartItem['price']) / $cartItem['mrp_price']) * 100);
                                            $saved_amount = ($cartItem['mrp_price'] - $cartItem['price']) * $cartItem['quantity'];
                                        } else {
                                            $discount_percent = 0;
                                            $saved_amount = 0;
                                        }
                        
                                        // Minimum order quantity for quantity controls
                                        $minimum_order = \App\CPU\ProductManager::get_product($cartItem['product_id']);
                                    @endphp
                                @if ($shippingMethod=='inhouse_shipping')
                                        <?php

                                        $admin_shipping = \App\Model\ShippingType::where('seller_id', 0)->first();
                                        $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';

                                        ?>
                                @else
                                        <?php
                                        if ($cartItem->seller_is == 'admin') {
                                            $admin_shipping = \App\Model\ShippingType::where('seller_id', 0)->first();
                                            $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
                                        } else {
                                            $seller_shipping = \App\Model\ShippingType::where('seller_id', $cartItem->seller_id)->first();
                                            $shipping_type = isset($seller_shipping) == true ? $seller_shipping->shipping_type : 'order_wise';
                                        }
                                        ?>
                                @endif

                                @if($cart_key==0)
                                    <div class="bg-primary-light py-2 px-2 px-sm-3 mb-3 mb-sm-4">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                            @if($cartItem->seller_is=='admin')
                                                <a href="{{route('shopView',['id'=>0])}}">
                                                    <h5 class="">{{\App\CPU\Helpers::get_business_settings('company_name')}}</h5>
                                                </a>
                                            @else
                                                <a href="{{route('shopView',['id'=>$cartItem->seller_id])}}">
                                                    <h5 class="">{{ \App\CPU\get_shop_name($cartItem['seller_id']) }}</h5>
                                                </a>
                                            @endif

                                            @if($physical_product && $shippingMethod=='sellerwise_shipping' && $shipping_type == 'order_wise')
                                                @php
                                                    $choosen_shipping=\App\Model\CartShipping::where(['cart_group_id'=>$cartItem['cart_group_id']])->first()
                                                @endphp

                                                @if(isset($choosen_shipping)==false)
                                                    @php $choosen_shipping['shipping_method_id']=0 @endphp
                                                @endif

                                                @php
                                                    $shippings=\App\CPU\Helpers::get_shipping_methods($cartItem['seller_id'],$cartItem['seller_is'])
                                                @endphp

                                                @if($physical_product && $shippingMethod=='sellerwise_shipping' && $shipping_type == 'order_wise')
                                                <div class="border bg-white rounded custom-ps-3">
                                                    <div class="shiiping-method-btn d-flex gap-2">
                                                        <div class="flex-middle flex-nowrap fw-semibold text-dark gap-2">
                                                            <i class="bi bi-truck"></i>
                                                            {{ translate('Shipping_Method') }}:
                                                        </div>
                                                        <div class="dropdown">
                                                            <select class="button border-0 form-control text-dark p-0"
                                                                    onchange="set_shipping_id(this.value,'{{$cartItem['cart_group_id']}}')">
                                                                <option>{{translate('choose_shipping_method')}}</option>
                                                                @foreach($shippings as $shipping)
                                                                    <option value="{{$shipping['id']}}" {{$choosen_shipping['shipping_method_id']==$shipping['id']?'selected':''}}>
                                                                        {{$shipping['title'].' ( '.$shipping['duration'].' ) '.\App\CPU\Helpers::currency_converter($shipping['cost'])}}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach

                            <div class="table-responsive d-none d-sm-block">
                                @php
                                    $physical_product = false;
                                    foreach ($group as $row) {
                                        if ($row->product_type == 'physical') {
                                            $physical_product = true;
                                        }
                                    }
                                @endphp
                                <table class="table align-middle">
                                    <thead class="table-light">
                                    <tr>
                                        <th class="border-0">{{ translate('product_details') }}</th>
                                        <th class="border-0 text-center">{{ translate('qty') }}</th>
                                        <th class="border-0 text-end">{{ translate('unit_price') }}</th>
                                        <th class="border-0 text-end">{{ translate('discount') }}</th>
                                        <th class="border-0 text-end">{{ translate('total') }}</th>
                                        @if ( $shipping_type != 'order_wise')
                                        <th class="border-0 text-end">{{ translate('shipping_cost') }} </th>
                                        @endif
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($group as $cart_key=>$cartItem)
                                        @php
                                            // Calculate totals
                                            $mrp_total = $cartItem['mrp_price'] * $cartItem['quantity'];
                                            $price_total = $cartItem['price'] * $cartItem['quantity'];
                            
                                            // Determine discount percent and saved amount
                                            if (!empty($cartItem['discount']) && $cartItem['discount'] > 0) {
                                                // Price-based discount
                                                $discount_percent = round(($cartItem['discount'] / $cartItem['price']) * 100);
                                                $saved_amount = $cartItem['discount'] * $cartItem['quantity'];
                                            } elseif ($cartItem['mrp_price'] && $cartItem['mrp_price'] > $cartItem['price'] && $is_mrp_strike == 1) {
                                                // MRP-based discount
                                                $discount_percent = round((($cartItem['mrp_price'] - $cartItem['price']) / $cartItem['mrp_price']) * 100);
                                                $saved_amount = ($cartItem['mrp_price'] - $cartItem['price']) * $cartItem['quantity'];
                                            } else {
                                                $discount_percent = 0;
                                                $saved_amount = 0;
                                            }
                            
                                            // Minimum order quantity for quantity controls
                                            $minimum_order = \App\CPU\ProductManager::get_product($cartItem['product_id']);
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="media align-items-center gap-3">
                                                    <div class="avatar avatar-xxl rounded border">
                                                        <img onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                                             src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$cartItem['thumbnail']}}"
                                                             class="dark-support img-fit rounded img-fluid overflow-hidden" alt="">
                                                    </div>
                                                    <div class="media-body d-flex gap-1 flex-column">
                                                        <h6 class="text-capitalize" style="--width: 20ch">
                                                            <a href="{{route('product',$cartItem['slug'])}}">{{$cartItem['name']}}</a>
                                                        </h6>
                                                        @foreach(json_decode($cartItem['variations'],true) as $key1 =>$variation)
                                                            <div class="fs-12">{{$key1}} : {{$variation}}</div>
                                                        @endforeach
                                                        <div class="fs-12">{{ translate('Unit_Price') }} : {{ \App\CPU\Helpers::currency_converter($cartItem['price']) }}</div>
                                                        @if($discount_percent > 0)
                                                            @if($cartItem['discount']<=0 && $cartItem['mrp_price'] && $cartItem['mrp_price'] > $cartItem['price'] && $is_mrp_strike == 1)
                                                                <del class="text-muted d-block">
                                                                    {{ \App\CPU\Helpers::currency_converter($cartItem['mrp_price']) }}
                                                                </del>
                                                            @endif
                                                            <div class="fs-12 text-success">
                                                                {{ translate('save') }} {{ $discount_percent }}%
                                                            </div>
                                                        @endif
                                                        <!-- ✅ Order Note input -->
                                                        <div class="mt-2">
                                                            <label for="order_note_{{ $cartItem['id'] }}" class="fs-12 mb-1">{{ translate('Order_Note') }}</label>
                                                            <textarea
                                                                class="form-control form-control-sm order-note"
                                                                data-cart-id="{{ $cartItem['id'] }}"
                                                                rows="2"
                                                                maxlength="50"
                                                                placeholder="{{ translate('Add special instructions for this item...') }}"
                                                            >{{ $cartItem['order_note'] ?? '' }}</textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                @php($minimum_order=\App\CPU\ProductManager::get_product($cartItem['product_id']))
                                                <div class="quantity quantity--style-two d-inline-flex">
                                                    <span class="quantity__minus " onclick="updateCartQuantityList('{{ $minimum_order->minimum_order_qty }}', '{{$cartItem['id']}}', '-1', '{{ $cartItem['quantity'] == $minimum_order->minimum_order_qty ? 'delete':'minus' }}')">
                                                        <i class="{{ $cartItem['quantity'] == (isset($cartItem->product->minimum_order_qty) ? $cartItem->product->minimum_order_qty : 1) ? 'bi bi-trash3-fill text-danger fs-10' : 'bi bi-dash' }}"></i>
                                                    </span>
                                                    <input type="text" class="quantity__qty" value="{{$cartItem['quantity']}}" name="quantity[{{ $cartItem['id'] }}]" id="cartQuantity{{$cartItem['id']}}"
                                                           onchange="updateCartQuantityList('{{ $minimum_order->minimum_order_qty }}', '{{$cartItem['id']}}', '0')" data-min="{{ isset($cartItem->product->minimum_order_qty) ? $cartItem->product->minimum_order_qty : 1 }}">
                                                    <span class="quantity__plus" onclick="updateCartQuantityList('{{ $minimum_order->minimum_order_qty }}', '{{$cartItem['id']}}', '1')">
                                                        <i class="bi bi-plus"></i>
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="text-end">{{ \App\CPU\Helpers::currency_converter($cartItem['price']*$cartItem['quantity']) }}</td>
                                            <td class="text-end">{{ \App\CPU\Helpers::currency_converter($cartItem['discount']*$cartItem['quantity']) }}</td>
                                            <td class="text-end">{{ \App\CPU\Helpers::currency_converter(($cartItem['price']-$cartItem['discount'])*$cartItem['quantity']) }}</td>
                                            <td>
                                                @if ( $shipping_type != 'order_wise')
                                                    {{ \App\CPU\Helpers::currency_converter($cartItem['shipping_cost']) }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Static Markup -->
                            <div class="d-flex flex-column d-sm-none">
                                @foreach($group as $cart_key=>$cartItem)
                                <div class="border-bottom d-flex align-items-start justify-content-between gap-2 py-2">
                                    <div class="media gap-2">
                                        <div class="avatar avatar-lg rounded border">
                                            <img onerror="this.src='{{ theme_asset('assets/img/image-place-holder.png') }}'"
                                                    src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$cartItem['thumbnail']}}"
                                                    class="dark-support img-fit rounded img-fluid overflow-hidden" alt="">
                                        </div>
                                        <div class="media-body d-flex gap-1 flex-column">
                                            <h6 class="text-truncate text-capitalize" style="--width: 20ch">
                                                <a href="{{route('product',$cartItem['slug'])}}">{{$cartItem['name']}}</a>
                                            </h6>
                                            @foreach(json_decode($cartItem['variations'],true) as $key1 =>$variation)
                                                <div class="fs-12">{{$key1}} : {{$variation}}</div>
                                            @endforeach
                                            <div class="fs-12">{{ translate('Unit_Price') }} : {{ \App\CPU\Helpers::currency_converter($cartItem['price']*$cartItem['quantity']) }}</div>
                                            <div class="fs-12">{{ translate('discount') }} : {{ \App\CPU\Helpers::currency_converter($cartItem['discount']*$cartItem['quantity']) }}</div>
                                            <div class="fs-12">{{ translate('total') }} : {{ \App\CPU\Helpers::currency_converter(($cartItem['price']-$cartItem['discount'])*$cartItem['quantity']) }}</div>
                                            @if ( $shipping_type != 'order_wise')
                                            <div class="fs-12">{{ translate('shipping_cost') }} : {{ \App\CPU\Helpers::currency_converter($cartItem['shipping_cost']) }}</div>
                                            @endif
                                            <!-- ✅ Order Note input -->
                                            <div class="mt-2">
                                                <label for="order_note_mobile_{{ $cartItem['id'] }}" class="fs-12 mb-1 d-block">{{ translate('Order_Note') }}</label>
                                                <textarea class="form-control form-control-sm order-note"
                                                          data-cart-id="{{ $cartItem['id'] }}"
                                                          id="order_note_mobile_{{ $cartItem['id'] }}"
                                                          rows="2"
                                                          placeholder="{{ translate('Add special instructions for this item...') }}">{{ $cartItem['order_note'] ?? '' }}</textarea>
                                            </div>
                                        </div>
                                    </div>

                                    @php($minimum_order=\App\CPU\ProductManager::get_product($cartItem['product_id']))
                                    <div class="quantity quantity--style-two flex-column d-inline-flex">
                                        <span class="quantity__minus " onclick="updateCartQuantityList('{{ $minimum_order->minimum_order_qty }}', '{{$cartItem['id']}}', '-1', '{{ $cartItem['quantity'] == $minimum_order->minimum_order_qty ? 'delete':'minus' }}')">
                                            <i class="{{ $cartItem['quantity'] == (isset($cartItem->product->minimum_order_qty) ? $cartItem->product->minimum_order_qty : 1) ? 'bi bi-trash3-fill text-danger fs-10' : 'bi bi-dash' }}"></i>
                                        </span>
                                        <input type="text" class="quantity__qty" value="{{$cartItem['quantity']}}" name="quantity[{{ $cartItem['id'] }}]" id="cartQuantity{{$cartItem['id']}}"
                                                onchange="updateCartQuantityList('{{ $minimum_order->minimum_order_qty }}', '{{$cartItem['id']}}', '0')" data-min="{{ isset($cartItem->product->minimum_order_qty) ? $cartItem->product->minimum_order_qty : 1 }}">
                                        <span class="quantity__plus" onclick="updateCartQuantityList('{{ $minimum_order->minimum_order_qty }}', '{{$cartItem['id']}}', '1')">
                                            <i class="bi bi-plus"></i>
                                        </span>
                                    </div>
                                </div>
                                @endforeach
                            </div>

                        @endforeach
                        @if(isset($cartItem) && !empty($cartItem))
                        @php($choosen_shipping_date = \App\Model\CartShipping::where(['cart_group_id' => $cartItem['cart_group_id']])->first())
                        <div class="row row-cols-1 row-cols-md-3 g-3 mb-3">
                            {{-- Express Delivery --}}
                            @if ($express_delivery == 1)
                                <div class="col-md-12">
                                    <label for="express_delivery" class="form-label fw-bold">
                                        {{ \App\CPU\translate('Delivery Type') }}
                                    </label>
                                </div>
                                <div class="col-md-6">
                                    <div class="border rounded shadow-sm p-3 d-flex align-items-center gap-3"
                                         style="border-color: {{ $web_config['primary_color'] }}; background-color: #f8f9fa;">
                                        <div class="form-check m-0">
                                
                                            <input 
                                                type="checkbox" 
                                                class="form-check-input" 
                                                id="express_delivery"
                                                name="express_delivery"
                                                onchange="set_express_delivery(this.checked ? 1 : 0, 'all_cart_group')" 
                                                {{ isset($choosen_shipping_date->express_delivery) && $choosen_shipping_date->express_delivery == 1 && $isExpressAvailable ? 'checked' : '' }}
                                                {{ !$isExpressAvailable ? 'disabled' : '' }}>
                                            
                                            <label class="form-check-label fw-semibold ms-2" for="express_delivery" style="color: {{ $web_config['primary_color'] }};">
                                                {{ \App\CPU\translate('Express Order') }}
                                            </label>
                                
                                        </div>
                                    </div>
                                
                                    @if(!$isExpressAvailable)
                                        <div class="mt-2 text-danger small">
                                            {{ \App\CPU\translate('Express delivery currently unavailable') }}
                                        </div>
                                    @endif
                                </div>
                            @endif
                        
                            {{-- Self Pickup --}}
                            @if ($self_pickup == 1)
                                <div class="col-md-3">
                                    <div class="border rounded shadow-sm p-3 d-flex align-items-center gap-3 {{ isset($choosen_shipping_date->express_delivery) && $choosen_shipping_date->express_delivery == 1 ? 'bg-light text-muted' : '' }}" style="border-color: {{ $web_config['primary_color'] }};">
                                        <div class="form-check m-0">
                                            <input 
                                                type="radio" 
                                                class="form-check-input" 
                                                id="shipping_type_of_one"
                                                name="shipping_type_of"
                                                value="self_pickup"
                                                onchange="self_picking_type(this.value, 'all_cart_group')" 
                                                {{ isset($choosen_shipping_date->express_delivery) && $choosen_shipping_date->express_delivery == 1 ? 'disabled' : '' }}
                                                {{ isset($cartItem->self_shipping_type) && $cartItem->self_shipping_type == 'self_pickup' ? 'checked' : '' }}>
                                            <label class="form-check-label fw-semibold ms-2" for="shipping_type_of_one" style="color: {{ $web_config['primary_color'] }};">
                                                {{ \App\CPU\translate('Self Pickup') }}
                                            </label>
                                        </div>
                                    </div>
                                </div>
                        
                                {{-- Delivery --}}
                                <div class="col-md-3">
                                    <div class="border rounded shadow-sm p-3 d-flex align-items-center gap-3 {{ isset($choosen_shipping_date->express_delivery) && $choosen_shipping_date->express_delivery == 1 ? 'bg-light text-muted' : '' }}" style="border-color: {{ $web_config['primary_color'] }};">
                                        <div class="form-check m-0">
                                            <input 
                                                type="radio" 
                                                class="form-check-input" 
                                                id="shipping_type_of_two"
                                                name="shipping_type_of"
                                                value="delivery"
                                                onchange="self_picking_type(this.value, 'all_cart_group')" 
                                                {{ isset($choosen_shipping_date->express_delivery) && $choosen_shipping_date->express_delivery == 1 ? 'disabled' : '' }}
                                                {{ isset($cartItem->self_shipping_type) && $cartItem->self_shipping_type == 'delivery' ? 'checked' : '' }}>
                                            <label class="form-check-label fw-semibold ms-2" for="shipping_type_of_two" style="color: {{ $web_config['primary_color'] }};">
                                                {{ \App\CPU\translate('Delivery') }}
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                        @endif
                        
                        
                        @php($cart_shipping_method=\App\CPU\Helpers::get_business_settings('cart_shipping_method'))
                        @if(isset($cartItem) && !empty($cartItem))
                        @if($cart_shipping_method ==0)
                            @php($choosen_shipping=\App\Model\CartShipping::where(['cart_group_id'=>$cartItem['cart_group_id']])->first())
                            @php($choosen_shipping['shipping_method_id']=0)
                        @endif
                        @if($shippingMethod=='inhouse_shipping' && $cart_shipping_method ==1)
                                <?php
                                $admin_shipping = \App\Model\ShippingType::where('seller_id', 0)->first();
                                $shipping_type = isset($admin_shipping) == true ? $admin_shipping->shipping_type : 'order_wise';
                                ?>
                            @if ($shipping_type == 'order_wise' && $physical_product)
                                @php($shippings=\App\CPU\Helpers::get_shipping_methods(1,'admin'))
                                @php($choosen_shipping=\App\Model\CartShipping::where(['cart_group_id'=>$cartItem['cart_group_id']])->first())
                                
                                @if(isset($choosen_shipping)==false)
                                    @php($choosen_shipping['shipping_method_id']=0)
                                @endif
                                
                                @if(floatval($total_amount) < floatval($free_shipping_limit_cost) && isset($cartItem->self_shipping_type) && $cartItem->self_shipping_type == 'delivery' && $radius_based_delivery_status == 0)
                                <div class="row">
                                    <div class="col-12">
                                        <select class="form-control text-dark" onchange="set_shipping_id(this.value,'all_cart_group')">
                                            <option>{{\App\CPU\translate('choose_shipping_method')}}</option>
                                            @foreach($shippings as $shipping)
                                                <option
                                                    value="{{$shipping['id']}}" {{$choosen_shipping['shipping_method_id']==$shipping['id']?'selected':''}}>
                                                    {{$shipping['title'].' ( '.$shipping['duration'].' ) '.\App\CPU\Helpers::currency_converter($shipping['cost'])}}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                @endif
                            @endif
                        @endif
                        @endif

                        @if(isset($choosen_shipping_date->express_delivery) && $choosen_shipping_date->express_delivery == 1)

                            @if($choosen_shipping_date->delivery_date == date('Y-m-d'))
                                <div class="alert alert-success d-flex align-items-center gap-2 p-3 rounded shadow-sm">
                                    <i class="bi bi-truck fs-4 text-success"></i>
                                    <div>
                                        <strong>Order Delivered:</strong> Within <span class="text-primary fw-bold">{{ $delivery_order_timeline_in_minutes }}</span> minutes.
                                    </div>
                                </div>
                            @elseif($choosen_shipping_date->delivery_date == date('Y-m-d', strtotime('tomorrow')))
                                <div class="alert alert-info d-flex align-items-center gap-2 p-3 rounded shadow-sm">
                                    <i class="bi bi-sunrise fs-4 text-info"></i>
                                    <div>
                                        <strong>Note:</strong> Your order will be delivered <span class="text-primary fw-bold">early morning tomorrow</span>.
                                    </div>
                                </div>
                            @endif
                        
                        @endif
                        
                        @if(isset($cartItem) && !empty($cartItem))
                            @if(isset($timeSlotActive) && $timeSlotActive == 1 && $area_wise_time_slots == 0)
                            @php($choosen_shipping=\App\Model\CartShipping::where(['cart_group_id'=>$cartItem['cart_group_id']])->first())
                           
                            <div class="row mb-3" {{ isset($choosen_shipping_date->express_delivery) && $choosen_shipping_date->express_delivery == 1 ? 'disabled' : '' }}>
                                <div class="col-12">
                                    
                                    <ul class="nav nav-pills my-3" id="myTab" role="tablist" style="display: flex; flex-wrap: nowrap; overflow-x: auto; gap: 10px; padding-bottom: 5px; scrollbar-width: none;">
                                        
                                        <?php
                                            $activeTabId = null;
                                            foreach (range(0, 1) as $i) {
                                                $date = \Carbon\Carbon::now()->addDays($i);
                                                $isToday = $date->isToday();
                                                $isTomorrow = $date->isTomorrow();
                                                $dayLabel = $isToday ? 'Today' : ($isTomorrow ? 'Tomorrow' : $date->format('D'));
                                                $tabId = $date->format('Y-m-d');
                                    
                                                // Check if this date has available time slots
                                                $hasAvailableSlots = collect($time_slots)->some(function ($slot) use ($date, $isToday) {
                                                    return !$isToday || strtotime($slot['end_time']) >= strtotime(now()->format('H:i:s'));
                                                });
                                    
                                                // Set the active tab (first available date)
                                                if ($activeTabId === null && $hasAvailableSlots) {
                                                    $activeTabId = $tabId;
                                                }
                                                
                                                $isActive = ($activeTabId === $tabId);
                                        ?>
                                            @if($isActive)
                                            <input type="hidden" id="selected_delivery_date" name="selected_delivery_date" value="{{$date->format('y-m-d')}}"/>
                                            @endif
                                            <li class="nav-item" role="presentation" style="flex: 1; min-width: 100px; text-align: center;">
                                                <button class="nav-link {{ $isActive ? 'active' : '' }}" 
                                                    id="pills-{{ $tabId }}-tab"
                                                    onclick="set_delivery_date('{{ $date->format('Y-m-d') }}','all_cart_group')"
                                                    data-bs-toggle="pill" 
                                                    data-bs-target="#pills-{{ $tabId }}" 
                                                    type="button" 
                                                    role="tab"
                                                    aria-controls="pills-{{ $tabId }}" 
                                                    aria-selected="{{ $isActive ? 'true' : 'false' }}"
                                                    style="width: 100%; padding: 10px; border-radius: 8px; 
                                                           background: {{ $isActive ? '#28a745' : '#f8f9fa' }}; 
                                                           color: {{ $isActive ? '#fff' : '#333' }}; 
                                                           font-weight: 600; border: 1px solid #ddd;">
                                                    {{ $dayLabel }} <br />
                                                    <small style="font-size: 12px; color: #666;">{{ $date->format('M j') }}</small>
                                                </button>
                                            </li>
                                        <?php } ?>
                                    </ul>
                                    <lable>{{ translate('Delivery Time Slot')}}</lable>
                                    <div class="tab-content" id="myTabContent" style="background: #fff; padding: 15px; border-radius: 8px;">
                                       
                                        <?php
                                            foreach (range(0, 7) as $i) {
                                                $date = \Carbon\Carbon::now()->addDays($i);
                                                $tabId = $date->format('Y-m-d');
                                                $isActive = ($activeTabId === $tabId);
                                        ?>
                                            <div class="tab-pane fade {{ $isActive ? 'show active' : '' }}" id="pills-{{ $tabId }}" role="tabpanel"
                                                aria-labelledby="pills-{{ $tabId }}-tab" tabindex="0">
                                                <ul style="list-style: none; padding: 0; margin: 0;">
                                                    <?php foreach ($time_slots as $time_slot) {
                                                        $start_time = date('H:i:s', strtotime($time_slot['start_time']));
                                                        $end_time = date('H:i:s', strtotime($time_slot['end_time']));
                                                        list($hours, $minutes, $seconds) = explode(':', $time_slot['cut_off_time']);
                                                        $cut_off_time = ($hours * 60) + $minutes + round($seconds / 60);
                                                        $cutoff_time = date('H:i:s', strtotime($start_time . ' - ' . $cut_off_time . ' minutes'));
                                                        $current_time = date('H:i:s');
                                                        $date_count = 0;
                                                        if (!empty($choosen_shipping_date->delivery_date)){
                                                            $date_count = \App\Model\Order::where(['delivery_date' => $choosen_shipping_date->delivery_date, 'time_slot_id' => $time_slot->id])->count();
                                                        }
                                                        if ($time_slot->min_order_qty > $date_count){
                                                            if ($date->isToday()) {
                                                            // Today: show only if current time is before cutoff
                                                            if ($start_time > $cutoff_time && $current_time < $cutoff_time){ ?>
                                                    
                                                                <li style="display: flex; justify-content: space-between; align-items: center; padding: 10px; border-bottom: 1px solid #ddd;">
                                                                    <div style="display: flex; align-items: center; gap: 8px;">
                                                                        <input type="radio" name="flexRadioDefault_{{ $tabId }}" id="radio_{{ $tabId }}_{{ $start_time }}"
                                                                            class="radio-input"
                                                                            onchange="set_delivery_time('{{ $time_slot['id'] }}', 'all_cart_group')"
                                                                            style="width: 18px; height: 18px; accent-color: #28a745; cursor: pointer;">
                                                                        <label for="radio_{{ $tabId }}_{{ $start_time }}" style="font-size: 14px; color: #333; cursor: pointer; margin: auto;">
                                                                            {{ $time_slot['start_time'] }} - {{ $time_slot['end_time'] }}
                                                                        </label>
                                                                    </div>
                                                                </li>
                                                    <?php   }
                                                        } else {
                                                            // Future dates: show all
                                                    ?>
                                                            <li style="display: flex; justify-content: space-between; align-items: center; padding: 10px; border-bottom: 1px solid #ddd;">
                                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                                    <input type="radio" name="flexRadioDefault_{{ $tabId }}" id="radio_{{ $tabId }}_{{ $start_time }}"
                                                                        class="radio-input"
                                                                        onchange="set_delivery_time('{{ $time_slot['id'] }}', 'all_cart_group')"
                                                                        style="width: 18px; height: 18px; accent-color: #28a745; cursor: pointer;">
                                                                    <label for="radio_{{ $tabId }}_{{ $start_time }}" style="font-size: 14px; color: #333; cursor: pointer; margin: auto;">
                                                                        {{ $time_slot['start_time'] }} - {{ $time_slot['end_time'] }}
                                                                    </label>
                                                                </div>
                                                            </li>
                                                    <?php } }
                                                        } ?>
                                                        
                                                </ul>
    
                                            </div>
                                        <?php } ?>
                                    </div>
    
                                </div>
                            </div>
    
                            
                            
                            @endif
                        @endif

                        @if( $cart->count() == 0)
                            <div class="d-flex justify-content-center align-items-center">
                                <h4 class="text-danger text-capitalize">{{ translate('cart_empty') }}</h4>
                            </div>
                        @endif

                        <form  method="get">
                            <div class="form-group mt-3">
                                <div class="row">
                                    <div class="col-12">
                                        <label for="phoneLabel" class="form-label input-label">{{translate('order_note')}} <span
                                                class="input-label-secondary">({{translate('Optional')}})</span></label>
                                        <textarea class="form-control w-100" rows="5" id="order_note" name="order_note" maxlength="200">{{ session('order_note')}}</textarea>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Order summery Content -->
            @include('theme-views.partials._order-summery')
        </div>
    </form>
</div>

@push('script')
<script>
    cartQuantityInitialize();

    function set_shipping_id(id, cart_group_id) {
        $.get({
            url: '{{url('/')}}/customer/set-shipping-method',
            dataType: 'json',
            data: {
                id: id,
                cart_group_id: cart_group_id
            },
            beforeSend: function () {
                $('#loading').addClass('d-grid');
            },
            success: function (data) {
                location.reload();
            },
            complete: function () {
                $('#loading').removeClass('d-grid');
            },
        });
    }

    function updateCartQuantityList(minimum_order_qty, key, incr, e) {
        let quantity = parseInt($("#cartQuantity" + key).val())+parseInt(incr);
        let ex_quantity = $("#cartQuantity" + key);
        if(minimum_order_qty > quantity && e != 'delete' ) {
            toastr.error('{{translate("minimum_order_quantity_cannot_be_less_than_")}}' + minimum_order_qty);
            $("#cartQuantity" + key).val(minimum_order_qty);
            return false;
        }

        if (ex_quantity.val() == ex_quantity.data('min') && e == 'delete') {
            $.post("{{ route('cart.remove') }}", {
                _token: '{{ csrf_token() }}',
                key: key
            },
            function (response) {
                updateNavCart();
                toastr.info("{{translate('Item has been removed from cart ')}}", {
                    CloseButton: true,
                    ProgressBar: true
                });
                let segment_array = window.location.pathname.split('/');
                let segment = segment_array[segment_array.length - 1];
                if (segment === 'checkout-payment' || segment === 'checkout-details') {
                    location.reload();
                }
                $('#cart-summary').empty().html(response.data);
            });
        }else{
            $.post('{{route('cart.updateQuantity')}}', {
                _token: '{{csrf_token()}}',
                key,
                quantity
            }, function (response) {
                if (response.status == 0) {
                    toastr.error(response.message, {
                        CloseButton: true,
                        ProgressBar: true
                    });
                    $("#cartQuantity" + key).val(response['qty']);
                } else {
                    if (response['qty'] == ex_quantity.data('min')) {
                        ex_quantity.parent().find('.quantity__minus').html('<i class="bi bi-trash3-fill text-danger fs-10"></i>')
                    } else {
                        ex_quantity.parent().find('.quantity__minus').html('<i class="bi bi-dash"></i>')
                    }
                    // ✅ Show toastr for increase/decrease
                    if (parseInt(incr) > 0) {
                        toastr.success("Qty of this item has been increased", {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    } else if (parseInt(incr) < 0) {
                        toastr.info("Qty of this item has been reduced.", {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    } else {
                        toastr.success("Qty of this item has been updated.", {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }
                    updateNavCart();
                    $('#cart-summary').empty().html(response);
                }
            });
        }
    }

    function checkout() {
        let order_note = $('#order_note').val();
        //console.log(order_note);
        $.post({
            url: "{{route('order_note')}}",
            data: {
                _token: '{{csrf_token()}}',
                order_note: order_note,

            },
            beforeSend: function () {
                $('#loading').addClass('d-grid');
            },
            success: function (data) {
                let url = "{{ route('checkout-details') }}";
                location.href = url;

            },
            complete: function () {
                $('#loading').removeClass('d-grid');
            },
        });
    }
    
    
    
</script>
<!-- Bootstrap JS (Ensure it's included at the end of body) -->
<script>
    document.addEventListener("DOMContentLoaded", function () {
        let tabButtons = document.querySelectorAll(".nav-link");
        
        tabButtons.forEach(button => {
            button.addEventListener("click", function () {
                // Remove active class from all tabs
                tabButtons.forEach(btn => {
                    btn.classList.remove("active");
                    btn.style.background = "#f8f9fa"; // Inactive background
                    btn.style.color = "#333"; // Inactive text color
                });
    
                // Add active class to the clicked tab
                this.classList.add("active");
                this.style.background = "#28a745"; // Active background
                this.style.color = "#fff"; // Active text color
            });
        });
        
        document.querySelectorAll('.order-note').forEach(function (textarea) {
            textarea.addEventListener('input', function () {
                let value = this.value;
        
                // Allow only letters, numbers, spaces, commas, and full stops
                value = value.replace(/[^a-zA-Z0-9 ,.]/g, '');
        
                // Limit to 50 characters
                if (value.length > 50) {
                    value = value.substring(0, 50);
                }
        
                this.value = value;
            });
            textarea.addEventListener('change', function () {
                let cartId = this.dataset.cartId;
                let orderNote = this.value;
    
                fetch("{{ route('cart.update-notes') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        cart_id: cartId,
                        order_note: orderNote
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        console.log('Note updated');
                    } else {
                        console.error('Update failed');
                    }
                })
                .catch(error => console.error('Error:', error));
            });
        });
    });
    
    
    $(document).ready(function() {
        // Example call with default values (modify as needed)
        let defaultDeliveryDate = document.getElementById('selected_delivery_date').value; // Set your default delivery date
        let defaultCartGroupId = "all_cart_group"; // Set your cart group ID
    
        set_delivery_date(defaultDeliveryDate, defaultCartGroupId);
    });
    </script>



@endpush
