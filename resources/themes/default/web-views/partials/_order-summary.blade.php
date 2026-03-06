<style>
    .cart_title {
        font-weight: 400 !important;
        font-size: 16px;
    }

    .cart_value {
        font-weight: 600 !important;
        font-size: 16px;
    }

    .cart_total_value {
        font-weight: 700 !important;
        font-size: 25px !important;
        color: {{$web_config['primary_color']}}     !important;
    }
</style>

<aside class="col-lg-4 pt-4 pt-lg-2">
    <div class="__cart-total">
        <div class="cart_total">
            @php($shippingMethod=\App\CPU\Helpers::get_business_settings('shipping_method'))
            @php($sub_total=0)
            @php($total_tax=0)
            @php($total_shipping_cost=0)
            @php($order_wise_shipping_discount=\App\CPU\CartManager::order_wise_shipping_discount())
            @php($total_discount_on_product=0)
            @php($cart=\App\CPU\CartManager::get_cart())
            @php($cart_group_ids=\App\CPU\CartManager::get_cart_group_ids())
            @php($shipping_cost=\App\CPU\CartManager::get_shipping_cost())
            @if($cart->count() > 0)
                @foreach($cart as $key => $cartItem)
                    @php($sub_total+=$cartItem['price']*$cartItem['quantity'])
                    @php($total_tax+=$cartItem['tax_model']=='exclude' ? ($cartItem['tax']*$cartItem['quantity']):0)
                    @php($total_discount_on_product+=$cartItem['discount']*$cartItem['quantity'])
                @endforeach

                @php($total_shipping_cost=$shipping_cost)
            @else
                <span>{{\App\CPU\translate('empty_cart')}}</span>
            @endif
            <div class="d-flex justify-content-between">
                <span class="cart_title">{{\App\CPU\translate('sub_total')}}</span>
                <span class="cart_value">
                    {{\App\CPU\Helpers::currency_converter($sub_total)}}
                </span>
            </div>
            <div class="d-flex justify-content-between">
                <span class="cart_title">{{\App\CPU\translate('tax')}}</span>
                <span class="cart_value">
                    {{\App\CPU\Helpers::currency_converter($total_tax)}}
                </span>
            </div>
            <div class="d-flex justify-content-between">
                <span class="cart_title">{{\App\CPU\translate('shipping')}}</span>
                <span class="cart_value">
                    {{\App\CPU\Helpers::currency_converter($total_shipping_cost)}}
                </span>
            </div>
            <div class="d-flex justify-content-between">
                <span class="cart_title">{{\App\CPU\translate('discount_on_product')}}</span>
                <span class="cart_value">
                    - {{\App\CPU\Helpers::currency_converter($total_discount_on_product)}}
                </span>
            </div>
            @if(session()->has('coupon_discount'))
                @php($coupon_discount = session()->has('coupon_discount')?session('coupon_discount'):0)
                <div class="d-flex justify-content-between">
                    <span class="cart_title">{{\App\CPU\translate('coupon_discount')}}</span>
                    <span class="cart_value" id="coupon-discount-amount">
                        - {{\App\CPU\Helpers::currency_converter($coupon_discount+$order_wise_shipping_discount)}}
                    </span>
                </div>
                @php($coupon_dis=session('coupon_discount'))
            @else
                <div class="pt-2">
                    <form class="needs-validation" action="javascript:" method="post" novalidate id="coupon-code-ajax">
                        <div class="form-group">
                            <input class="form-control input_code" type="text" name="code" placeholder="{{\App\CPU\translate('Coupon code')}}"
                                required>
                            <div class="invalid-feedback">{{\App\CPU\translate('please_provide_coupon_code')}}</div>
                        </div>
                        <button class="btn btn--primary btn-block" type="button" onclick="couponCode()">{{\App\CPU\translate('apply_code')}}
                        </button>
                    </form>
                </div>
                
                <a style="text-decoration-line: underline;color:{{$web_config['primary_color']}};" type="button" data-toggle="modal" data-target="#exampleModalCenter123">{{\App\CPU\translate('available_coupons')}}
                        </a>
                <div class="modal fade" id="exampleModalCenter123" tabindex="-1"
                                                            role="dialog" aria-labelledby="exampleModalCenterTitle"
                                                            aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered" role="document">
                        <div class="modal-content" style="height: 580px;overflow-y: scroll;">
                            <div class="modal-header">
                                <h5 class="modal-title" id="exampleModalLongTitle">
                                    COUPONS</h5>
                                <button type="button" class="close" id="close"
                                    data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            
                            <section class="container">
                              </br>
                              <div class="row">
                                  <?php
                                  $curr=date('Y-m-d',strtotime(now()));
                                  $coupons=\App\Model\Coupon::active()->where('expire_date','>=',  $curr)->whereIn('customer_id', [auth('customer')->id(), '0'])->get();
                                  ?>
                                  @if($coupons->count()>0)
                                 @foreach($coupons as $coupon)
                                <article class="cards fl-left">
                                  <section class="date">
                                    <time datetime="23th feb">
                                      <span>{{date('d',strtotime($coupon->start_date))}}</span><span>{{date('M,Y',strtotime($coupon->start_date))}}</span>
                                      </br>
                                      @if($coupon->discount_type=="percentage")
                                            <span>{{'GET '}}{{($coupon->discount)}}{{'%  OFF'}}</span>
                                      @else
                                            <span>{{'GET '}}{{\App\CPU\Helpers::currency_converter($coupon->discount)}}{{' OFF'}}</span>
                                      @endif
                                    </time>
                                  </section>
                                  <section class="card-cont">
                                    <small style="text-transform: uppercase;">{{ $coupon->coupon_type }}</small>
                                    <h3><b>{{ $coupon->title }}</b></h3>
                                    <div class="even-date">
                                     <!--<i class="fa fa-calendar"></i>-->
                                     <time>
                                         <?php
                                            $now = $coupon->expire_date;
                                            $date = $now->toDateString();
                                            $day = $now->format('l');
                                         ?>
                                       
                                       <span>Expiry Date : {{$day}}{{' '}}{{date('d M, Y',strtotime($date))}}</span>
                                       <!--<span>08:55pm to 12:00 am</span>-->
                                     </time>
                                    </div>
                                   <div class="even-info"> 
                                       <h4 style="font-size: initial;margin-top: 10px;"><b>Coupon Code : {{$coupon->code}}</b></h4>
                                   </div>
                                   <span>Minimum Purchase : {{\App\CPU\Helpers::currency_converter($coupon->min_purchase)}}</span>
                                    <a type=button onclick="popupcouponCode('{{$coupon->code}}')" style="background-color:{{$web_config['primary_color']}};">Copy</a>
                                  </section>
                                </article>
                                @endforeach
                                @else
                                <div style="text-align: center;margin-top: 40%;font-size: large;margin-left: 40%;">
                                    <img class="mb-3 w-120px" src="{{ asset('public/assets/back-end/svg/illustrations/sorry.svg') }}"
                                        alt="Image Description">
                                    <p class="mb-0">No data to show</p>
                                </div>
                                @endif
                                
                              </div>
                              
                            </section>
                            
                        </div>
                    </div>
                </div>
                
                @php($coupon_dis=0)
            @endif
            <hr class="mt-2 mb-2">
            <div class="d-flex justify-content-between">
                <span class="cart_title">{{\App\CPU\translate('total')}}</span>
                <span class="cart_value">
                {{\App\CPU\Helpers::currency_converter($sub_total+$total_tax+$total_shipping_cost-$coupon_dis-$total_discount_on_product-$order_wise_shipping_discount)}}
                </span>
            </div>
        </div>
        <div class="container mt-2">
            <div class="row p-0">
                <div class="col-md-3 p-0 text-center mobile-padding">
                    <img class="order-summery-footer-image" src="{{asset("public/assets/front-end/png/delivery.png")}}" alt="">
                    <div class="deal-title">3 {{\App\CPU\translate('days_free_delivery')}} </div>
                </div>

                <div class="col-md-3 p-0 text-center">
                    <img class="order-summery-footer-image" src="{{asset("public/assets/front-end/png/money.png")}}" alt="">
                    <div class="deal-title">{{\App\CPU\translate('money_back_guarantee')}}</div>
                </div>
                <div class="col-md-3 p-0 text-center">
                    <img class="order-summery-footer-image" src="{{asset("public/assets/front-end/png/Genuine.png")}}" alt="">
                    <div class="deal-title">100% {{\App\CPU\translate('genuine')}} {{\App\CPU\translate('product')}}</div>
                </div>
                <div class="col-md-3 p-0 text-center">
                    <img class="order-summery-footer-image" src="{{asset("public/assets/front-end/png/Payment.png")}}" alt="">
                    <div class="deal-title">{{\App\CPU\translate('authentic_payment')}}</div>
                </div>
            </div>
        </div>
    </div>
</aside>
