@php
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\DB;
    use App\Model\Coupon;
    use App\Model\CorporateUser;
    use App\CPU\CartManager;
    use App\CPU\Helpers;
    
    $branch_id = session()->get('branch_id') ?? 1;
    $deletedProducts_order_summary = [];
    
    if (Auth::guard('customer')->check()) {
        $deletedProducts_order_summary = DB::table('deleted_free_products')
            ->where('customer_id', Auth::guard('customer')->id())
            ->whereNull('order_id')
            ->pluck('product_id')
            ->toArray();
    }
    
    $random_coupon = collect();
    $customerId = Auth::guard('customer')->id();
    $user = App\User::find($customerId);

    if ($customerId) {
        // --- Check if customer is corporate ---
        $corporateIds = CorporateUser::join('corporate_coupons', 'corporate_users.corporate_id', '=', 'corporate_coupons.id')
            ->where('corporate_users.customer_id', $customerId)
            ->where('corporate_coupons.status', 1)
            ->pluck('corporate_coupons.id')
            ->toArray();
    
        $isCorporate = !empty($corporateIds);
    
        // --- Customer-specific coupons ---
        $customerCoupons = Coupon::with('seller')
            ->where([
                ['status', 1],
                ['visible_status', 1],
                ['customer_id', $customerId],
                ['branch_id', $branch_id]
            ])
            ->where(['branch_id' => $branch_id])
            ->whereDate('start_date', '<=', now())
            ->whereDate('expire_date', '>=', now())
            ->inRandomOrder()
            ->get();
    
        $random_coupon = $random_coupon->merge($customerCoupons);
    
        // --- Corporate or Public coupons ---
        if ($isCorporate) {
            $corporateCoupons = Coupon::with('seller')
                ->whereNotNull('corporate_type')
                ->where([
                    ['status', 1],
                    ['visible_status', 1],
                    ['customer_id', 0],
                    ['branch_id', $branch_id]
                ])
                ->where(['branch_id' => $branch_id])
                ->whereIn('corporate_id', $corporateIds)
                ->whereDate('start_date', '<=', now())
                ->whereDate('expire_date', '>=', now())
                ->inRandomOrder()
                ->get();
    
            $random_coupon = $random_coupon->merge($corporateCoupons);
        } else {
            $publicCoupons = Coupon::with('seller')
                ->whereNull('corporate_type')
                ->where([
                    ['status', 1],
                    ['visible_status', 1],
                    ['customer_id', 0],
                    ['branch_id', $branch_id]
                ])
                ->where(['branch_id' => $branch_id])
                ->whereDate('start_date', '<=', now())
                ->whereDate('expire_date', '>=', now())
                ->inRandomOrder()
                ->get();
    
            $random_coupon = $random_coupon->merge($publicCoupons);
        }
    
    } else {
        // --- Guest user: only public coupons ---
        $publicCoupons = Coupon::with('seller')
            ->whereNull('corporate_type')
            ->where([
                ['status', 1],
                ['visible_status', 1],
                ['customer_id', 0],
                ['branch_id', $branch_id]
            ])
            ->where(['branch_id' => $branch_id])
            ->whereDate('start_date', '<=', now())
            ->whereDate('expire_date', '>=', now())
            ->inRandomOrder()
            ->get();
    
        $random_coupon = $random_coupon->merge($publicCoupons);
    }
    
    // --- Final result: unique and limit to 3 ---
    $random_coupon = $random_coupon->unique('id')->values();
    
    $total_loyalty_point = 0;
    $redemption_points = 0;
    
    /* -----------------------------
     | BASIC INIT
     |-----------------------------*/
    $current_url = request()->segment(count(request()->segments()));
    $shippingMethod = \App\CPU\Helpers::get_business_settings('shipping_method');

    $product_price_total = 0;
    $total_tax = 0;
    $total_shipping_cost = 0;
    $order_wise_shipping_discount=\App\CPU\CartManager::order_wise_shipping_discount();
    $total_discount_on_product = 0;

    $cart = \App\CPU\CartManager::get_cart();
    $cart_group_ids = \App\CPU\CartManager::get_cart_group_ids();
    $shipping_cost = \App\CPU\CartManager::get_shipping_cost();
    $platform_charges = \App\CPU\CartManager::get_platform_charges();
    
    $wallet_selection_amount = optional($cart->first())->wallet_amount ?? 0;
    $wallet_selection_status = optional($cart->first())->wallet_status ?? 0;
    
    $loyality_selection_amount = optional($cart->first())->loyalty_amount ?? 0;
    $loyality_selection_status = optional($cart->first())->loyalty_status ?? 0;

    $grand_total = \App\CPU\CartManager::cart_grand_wallet_total_two();
    $grand_total_with_loyalty_with_out_wallet = \App\CPU\CartManager::cart_grand_total_with_loyalty_with_out_wallet();
    $grand_total_with_wallet_with_out_loyality = \App\CPU\CartManager::cart_grand_total_with_wallet_with_out_loyality();

    if ($cart->count() > 0) {
        foreach ($cart as $cartItem) {
            $product_price_total += $cartItem->price * $cartItem->quantity;
            $total_tax += $cartItem->tax_model === 'exclude'
                ? ($cartItem->tax * $cartItem->quantity)
                : 0;
            $total_discount_on_product += $cartItem->discount * $cartItem->quantity;
        }

        $total_shipping_cost = $shipping_cost;
    }

    $user = auth('customer')->user();
    $walletBalance = $user->wallet_balance ?? 0;

    $digital_payment = \App\CPU\Helpers::get_business_settings('digital_payment');
    $wallet_status = \App\CPU\Helpers::get_business_settings('wallet_status');

    $loyalty_point_status = \App\CPU\Helpers::get_business_settings('loyalty_point_status');
    $loyalty_point_minimum_point = \App\CPU\Helpers::get_business_settings('loyalty_point_minimum_point');

    $total_loyalty_point = $user->loyalty_point ?? 0;
    $redemption_points = $total_loyalty_point > 0
        ? ($total_loyalty_point / \App\CPU\Helpers::get_business_settings('loyalty_point_exchange_rate'))
        : 0;
        
    $walletSelectionAmount = $wallet_selection_amount > 0 ? $wallet_selection_amount : $walletBalance;
    
    $loyalty_conversion_enabled = \App\CPU\Helpers::get_business_settings('loyalty_currency_conversion_status') ?? 0;
    $loyality_minimum_points = \App\CPU\Helpers::get_business_settings('loyalty_point_minimum_point') ?? 0;
 
@endphp
<div class="col-lg-4">
    <div class="card text-dark h-100">
        <div class="card-body px-sm-4 d-flex flex-column gap-2">
            @php($current_url=request()->segment(count(request()->segments())))
            @php($shippingMethod=\App\CPU\Helpers::get_business_settings('shipping_method'))
            @php($product_price_total=0)
            @php($total_tax=0)
            @php($total_shipping_cost=0)
            @php($order_wise_shipping_discount=\App\CPU\CartManager::order_wise_shipping_discount())
            @php($total_discount_on_product=0)
            @php($cart=\App\CPU\CartManager::get_cart())
            @php($cart_group_ids=\App\CPU\CartManager::get_cart_group_ids())
            @php($shipping_cost=\App\CPU\CartManager::get_shipping_cost())
            @php($wallet_selection_amount = optional($cart->first())->wallet_amount ?? 0)
            @php($wallet_selection_status = optional($cart->first())->wallet_status)
            @php($grand_total = \App\CPU\CartManager::cart_grand_wallet_total_two())
            @php($platform_charges = \App\CPU\CartManager::get_platform_charges())
            @if($cart->count() > 0)
                @foreach($cart as $key => $cartItem)
                    @php($product_price_total+=$cartItem['price']*$cartItem['quantity'])
                    @php($total_tax+=$cartItem['tax_model']=='exclude' ? ($cartItem['tax']*$cartItem['quantity']):0)
                    @php($total_discount_on_product+=$cartItem['discount']*$cartItem['quantity'])
                @endforeach

                @php($total_shipping_cost=$shipping_cost)
            @else
                <span>{{ translate('empty_cart') }}</span>
            @endif
            
            @if ($digital_payment['status']==1 && $wallet_status==1 && auth('customer')->check() && $grand_total > $walletSelectionAmount && $walletSelectionAmount > 0 && $loyalty_conversion_enabled == 1)
            
            <div hidden>
                <div class="d-flex mb-3">
                    <h5>{{ translate('Wallet Redemption') }}</h5>
                </div>
                <div class="custom-control custom-radio">
                    <input type="checkbox" 
                           style="color: {{ $web_config['primary_color'] }};"
                           class="custom-control-input" 
                           value="{{ $walletSelectionAmount }}" 
                           name="wallet_selection_amount" 
                           id="wallet_selection_amount_one"
                           {{ (optional($cart->first())->wallet_status ?? 0) == 1 ? 'checked' : '' }}
                           onchange="selected_wallet_amount(this.checked, this.value, 'all_cart_group')">
                           
                    <label class="custom-control-label" for="wallet_selection_amount_one">
                        <strong>{{ \App\CPU\translate('wallet_balance') }}</strong>
                    </label>
                </div>
            
                <div>
                    <h7>{{ \App\CPU\translate('your_current_wallet_balance_is_') }} 
                        <b>{{ \App\CPU\Helpers::currency_converter($walletBalance) }}</b>
                    </h7>
                </div>
            
                <hr>
            </div>
            @endif
            
            {{-- ===============================
            | 🎁 LOYALTY POINTS
            |===============================--}}
            @if ($loyalty_point_status == 1 && auth('customer')->check() && $redemption_points > 0 && $loyalty_conversion_enabled == 0 && $total_loyalty_point >= $loyality_minimum_points)

            <div class="mb-3 border rounded p-3 bg-light">
                <h5 class="mb-2">🎁 {{ translate('Loyalty Points Redemption') }}</h5>
            
                <label class="d-flex align-items-center gap-2 cursor-pointer">
                    <input type="checkbox"
                           id="use_loyalty"
                           {{ (optional($cart->first())->loyalty_amount ?? 0) > 0 ? 'checked' : '' }}
                           onchange="toggleLoyalty(this.checked)">
            
                    <strong>
                        {{ $total_loyalty_point }} {{ translate('Points') }}
                        <span class="text-success">
                            ({{ \App\CPU\Helpers::currency_converter($redemption_points) }})
                        </span>
                    </strong>
                </label>
            
                <small class="text-muted d-block mt-1">
                    {{ translate('Loyalty points are applied first to reduce your order total.') }}
                </small>
            </div>
            
            @endif

            
           
            {{-- ===============================
            | 💰 WALLET
            |===============================--}}
            @if ($wallet_status == 1 && auth('customer')->check() && $walletBalance > 0 && $grand_total_with_loyalty_with_out_wallet > $walletSelectionAmount && $walletSelectionAmount > 0 && $loyalty_conversion_enabled == 0)

            <div class="mb-3 border rounded p-3 bg-light"   {{ ($redemption_points > 0 && $loyality_selection_status == 0 && $loyalty_point_status == 1) ? 'disabled' : '' }}>
                <h5 class="mb-2">💰 {{ translate('Wallet Balance Redemption') }}</h5>
            
                <label class="d-flex align-items-center gap-2 cursor-pointer">
                    <input type="checkbox"
                           id="use_wallet"
                           {{ (optional($cart->first())->wallet_status ?? 0) == 1 ? 'checked' : '' }}
                           onchange="toggleWallet(this.checked)">
            
                    <strong>
                        {{ translate('Use Wallet Balance') }}
                        <span class="text-success">
                            ({{ \App\CPU\Helpers::currency_converter($walletBalance) }})
                        </span>
                    </strong>
                </label>
            
                <small class="text-muted d-block mt-1">
                    {{ translate('Wallet balance will be used after loyalty points.') }}
                </small>
            </div>
            
            @endif
            
            <div class="d-flex mb-3">
                <h5>{{ translate('Order_Summary') }}</h5>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>{{ translate('Item_Price') }}</div>
                <div>{{\App\CPU\Helpers::currency_converter($product_price_total)}}</div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>{{ translate('Product_Discount') }}</div>
                <div>{{\App\CPU\Helpers::currency_converter($total_discount_on_product)}}</div>
            </div>

            @if((!session()->has('coupon_corporate_type') && !session()->has('coupon_discount')) || (session()->has('coupon_corporate_type') && session()->has('coupon_discount')))
                @if(!session()->has('coupon_corporate_type') && !session()->has('coupon_discount'))
                    @php($coupon_discount = 0)
                @endif
                <form class="needs-validation" action="javascript:" method="post" novalidate id="coupon-code-ajax">
                    <div class="form-group my-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="promo-code" class="fw-semibold mb-0">{{ translate('Promo_Code') }}</label>
                            <a class="btn-link text-primary"
                               
                               data-bs-toggle="modal"
                               data-bs-target="#availableCouponsModal">
                               {{ translate('Available Coupons') }}
                            </a>
                        </div>
                    
                        <div class="form-control focus-border pe-1 rounded d-flex align-items-center">
                            <input type="text" name="code" id="promo-code"
                                   class="w-100 text-dark bg-transparent border-0 focus-input"
                                   placeholder="{{ translate('write_coupon_code_here') }}" required>
                            <button class="btn btn-primary" onclick="couponCode()">{{ translate('apply') }}</button>
                        </div>
                    </div>
                    <span id="coupon-apply" data-url="{{ route('coupon.apply') }}"></span>
                </form>
                @if(!session()->has('coupon_corporate_type') && !session()->has('coupon_discount'))
                @php($coupon_dis=0)
                @endif
            @endif

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>{{ translate('Sub_total') }}</div>
                <div>{{\App\CPU\Helpers::currency_converter($product_price_total - $total_discount_on_product)}}</div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>{{ translate('tax') }}</div>
                <div>{{\App\CPU\Helpers::currency_converter($total_tax)}}</div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>{{ translate('shipping') }}</div>
                <div class="text-primary">{{\App\CPU\Helpers::currency_converter($total_shipping_cost)}}</div>
            </div>
            @if($platform_charges > 0)
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>{{ translate('platform fee') }}</div>
                <div class="text-primary"> {{\App\CPU\Helpers::currency_converter($platform_charges)}}</div>
            </div>
            @endif
            @if(session()->has('coupon_discount'))
                @php($coupon_discount = session()->has('coupon_discount')?session('coupon_discount'):0)
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        {{ session()->has('coupon_corporate_type') && session()->has('coupon_corporate_type_of_d') 
                            ? (session('coupon_corporate_type_of_d') == 'anniversary_discounts' 
                                ? translate('anniversary_discount') 
                                : translate('standard_discount')) 
                            : translate('coupon_discount') }}
                    </div>
                    <div class="text-primary">- {{\App\CPU\Helpers::currency_converter($coupon_discount+$order_wise_shipping_discount)}}</div>
                </div>
                @php($coupon_dis=session('coupon_discount'))
            @endif
            
            @if($wallet_selection_amount>0)
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>{{ translate('wallet') }}</div>
                <div class="text-primary">- {{\App\CPU\Helpers::currency_converter($wallet_selection_amount)}}</div>
            </div>
            @endif
            
            @if($loyality_selection_amount>0)
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>{{ translate('Reward Points') }}</div>
                <div class="text-primary">- {{\App\CPU\Helpers::currency_converter($loyality_selection_amount)}}</div>
            </div>
            @endif


            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h4>{{ translate('total') }}</h4>
                <h2 class="text-primary">{{\App\CPU\Helpers::currency_converter($product_price_total+$total_tax+$total_shipping_cost-$coupon_dis-$total_discount_on_product-$order_wise_shipping_discount-$wallet_selection_amount-$loyality_selection_amount+$platform_charges)}}</h2>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4">
                <a href="{{ route('home') }}" class="btn-link text-primary"><i class="bi bi-chevron-double-left fs-10"></i> {{ translate('Continue_Shopping') }}</a>
                @if(!Request::is('checkout-payment'))
                <a href="javascript:void(0);" 
                   id="proceedBtn"
                   class="btn btn-primary">
                    {{ translate('Proceed_to_Next') }}
                </a>
                @endif
            </div>
        </div>
    </div>
</div>


{{-- Coupons Modal --}}
<div class="modal fade" id="availableCouponsModal" tabindex="-1" aria-labelledby="availableCouponsLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="height:580px; overflow-y:auto;">
      <div class="modal-header">
        <h5 class="modal-title" id="availableCouponsLabel">{{ translate('COUPONS') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <section class="container py-3">
        @if(count($random_coupon) > 0)
          <div class="d-flex flex-column gap-3">
            @foreach($random_coupon as $coupon)
              @php($couponLimit = App\Model\Order::where(['customer_id'=> auth('customer')->id(), 'coupon_code'=> $coupon->code])->where('branch_id',$branch_id)->groupBy('order_group_id')->get()->count())
              <div class="club-card card custom-border-color hover-shadow" onclick="coupon_copy_two('{{ $coupon->code }}')"@if($couponLimit>=$coupon->limit) disabled
                          @endif>
                <div class="d-flex flex-column gap-2 p-3">
                  <h5 class="d-flex gap-2 align-items-center">
                    @if($coupon->coupon_type == 'free_delivery')
                      {{ translate($coupon->coupon_type) }}
                      <img src="{{ theme_asset('assets/img/svg/delivery-car.svg') }}" alt="" class="svg">
                    @else
                      {{ $coupon->discount_type == 'amount' 
                          ? \App\CPU\Helpers::currency_converter($coupon->discount)
                          : $coupon->discount.'%' }} OFF
                      <img src="{{ theme_asset('assets/img/svg/dollar.svg') }}" alt="" class="svg">
                    @endif
                  </h5>

                  <h6 class="fs-12">
                    <span class="text-muted">
                      @if($coupon->seller_id != NULL) {{ translate('for') }} @endif
                    </span>
                    <span class="text-uppercase">
                      @if($coupon->seller_id == '0')
                        {{ translate('All_Shops') }}
                      @elseif($coupon->seller_id == NULL)
                        {{-- Skip --}}
                      @else
                        <a class="shop-name" 
                           onclick="location.href='{{ route('shopView', ['id'=>$coupon->seller->shop['id']]) }}'">
                          {{ isset($coupon->seller->shop) ? $coupon->seller->shop->name : '' }}
                        </a>
                      @endif
                    </span>
                  </h6>

                  <h5 class="text fs-12">
                    {{ translate('Minimum Purchase') }}: 
                    {{ \App\CPU\Helpers::currency_converter($coupon->min_purchase) }}
                  </h5>

                  <h6 class="text-primary fs-12">
                    {{ translate('code') }}: {{ $coupon->code }}
                  </h6>
                </div>
              </div>
            @endforeach
          </div>
        @else
          <div class="text-center my-5">
            <img class="mb-3 w-120px" src="{{ asset('public/assets/back-end/svg/illustrations/sorry.svg') }}" alt="No Coupons">
            <p class="mb-0">{{ translate('No data to show') }}</p>
          </div>
        @endif
      </section>
    </div>
  </div>
</div>
<script>
    const deletedProducts = @json($deletedProducts_order_summary);

    document.getElementById('proceedBtn').addEventListener('click', function() {
        if (deletedProducts.length > 0) {
            Swal.fire({
                title: 'Attention!',
                text: 'You have removed some free products. Do you want to continue adding them?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, continue',
                cancelButtonText: 'No, cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Re-add all deleted products via AJAX
                    $.ajaxSetup({
                        headers: {
                            "X-CSRF-TOKEN": $('meta[name="_token"]').attr("content"),
                        },
                    });

                    $.ajax({
                        url: "{{ route('cart.add-free-product') }}",
                        method: "POST",
                        data: { deleted_products: deletedProducts },
                        beforeSend: function () {
                            $("#loading").addClass("d-grid");
                        },
                        success: function (data) {
                            if (data.status == 1) {
                                Swal.fire({
                                    icon: "success",
                                    title: "Free Products",
                                    text: data.message,
                                }).then(() => {
                                    proceedAction(); // continue after success
                                });
                            } else {
                                Swal.fire({
                                    icon: "error",
                                    title: "Free Products",
                                    text: data.message,
                                });
                            }
                        },
                        error: function (xhr) {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: xhr.responseJSON?.message || "Something went wrong. Please try again.",
                            });
                        },
                        complete: function () {
                            $("#loading").removeClass("d-grid");
                        },
                    });
                }else{
                    proceedAction();
                }
            });
        } else {
            proceedAction(); // if no deleted products, just continue
        }
    });

    function proceedAction() {
        const currentUrl = "{{ $current_url ?? '' }}";

        if (currentUrl === 'shop-cart' || ['updateQuantity', 'remove'].includes(currentUrl)) {
            checkout();
        } else if (currentUrl === 'checkout-details') {
            proceed_to_next();
        }
    }
</script>