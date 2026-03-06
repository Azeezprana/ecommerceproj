@extends('theme-views.layouts.app')

@section('title', translate('Payment_Details').' | '.$web_config['name']->value.' '.translate(' Ecommerce'))
@push('css_or_js')
    <style>
        .stripe-button-el {
            display: none !important;
        }

        .razorpay-payment-button {
            display: none !important;
        }
        
        .datepicker-input {
            width: 100%;
            padding: 10px;
            border: 1px solid {{ $web_config['primary_color'] }};
            border-radius: 8px;
            outline: none;
            font-size: 16px;
            text-align: center;
            transition: 0.3s;
          }
          .datepicker-input:focus {
            border-color: #45a049;
            box-shadow: 0 0 8px rgba(72, 239, 128, 0.5);
          }
          
        .select2, .select2-dropdown, .select2-container--default .select2-search__field, .select2-container--default .select2-selection--single {
            background-color: var(--bs-white) !important;
            border-color: {{ $web_config['primary_color'] }} !important;
        }
    </style>

    {{--stripe--}}
    <script src="https://polyfill.io/v3/polyfill.min.js?version=3.52.1&features=fetch"></script>
    <script src="https://js.stripe.com/v3/"></script>
    {{--stripe--}}
    
    <!-- Include Flatpickr CSS and JS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
@endpush

@section('content')

    <?php
        $branch_id = session()->get('branch_id') ?? 1;
        $self_pickup = \App\CPU\Helpers::get_business_settings('self_pickup');
        $self_pickup_cod_payment_toggle = \App\CPU\Helpers::get_business_settings('self_pickup_cod_payment_toggle');
        // $free_shipping_limit_cost = \App\CPU\Helpers::get_business_settings('free_delivery_order_amount');
        $free_shipping_limit_cost = \App\CPU\CartManager::get_free_delivery_order_amount();
        if ($free_shipping_limit_cost === null || $free_shipping_limit_cost === 0) {
            $free_shipping_limit_cost = \App\CPU\Helpers::get_business_settings('free_delivery_order_amount') ?? 0;
        }
        $grand_total = \App\CPU\CartManager::cart_grand_total_without_shipping_cost();
        $total_amount = \App\CPU\BackEndHelper::usd_to_currency($grand_total - (session()->has('coupon_discount') ? session('coupon_discount') : 0));
        
        $final_grand_total = \App\CPU\CartManager::cart_grand_total_without_shipping_cost() + session('radius_based_delivery_charge');
        $coupon_type = session('coupon_type','');
        $radius_based_delivery_charge = session()->has('radius_based_delivery_charge') 
            ? session('radius_based_delivery_charge') 
            : 0;
        
        // Free delivery coupon → shipping discount
        $order_wise_shipping_cost = $coupon_type == 'free_delivery'
            ? $radius_based_delivery_charge
            : 0;
            
            
        // CALCULATE ORDER AMOUNT CLEANLY
        $shipping_discount = 0;
        
        if ($coupon_type == 'free_delivery') {
            $shipping_discount = \App\CPU\CartManager::order_wise_shipping_discount() - $order_wise_shipping_cost;
        }
        
        $order_amount =
                  \App\CPU\CartManager::cart_grand_total()
                - (session()->has('coupon_discount') ? session('coupon_discount') : 0)
                + \App\CPU\CartManager::get_cart_wallet_amount()
                + \App\CPU\CartManager::get_cart_loyalty_amount()
                + $shipping_discount;
        $shippingAddress = App\Model\ShippingAddress::where('id', session('address_id'))->first();
        $cart = \App\Model\Cart::where(['customer_id' => auth('customer')->id()])->first();
        $self_pick_up_type = $cart->self_shipping_type;
        $loyalty_total_amount = $cart->loyalty_amount ?? 0;
        $timeSlots = App\Model\TimeSlot::active()->where('branch_id', $branch_id)->where('time_slot_type',$self_pick_up_type == 'self_pickup' ? 'self_pickup' : 'customer')
                    ->whereNotNull('area')->where('area', $shippingAddress['area'])->get();
        $cod_limit_order_amount = \App\CPU\Helpers::get_business_settings('cod_limit_order_amount') ?? 0;
        $area_wise_time_slots = \App\CPU\Helpers::get_business_settings('area_wise_time_slots');
        
        $allDays = [];
        $slotsByDay = []; // Store time slots grouped by day
        
        foreach ($timeSlots as $slot) {
            $daysArray = json_decode($slot->days, true); // Decode JSON to array
            $allDays = array_merge($allDays, $daysArray);
            
            // Group time slots by days
            foreach ($daysArray as $day) {
                $slotsByDay[$day][] = [
                    'id' => $slot->id,
                    'start_time' => $slot->start_time,
                    'end_time' => $slot->end_time,
                    'cut_off_time' => $slot->cut_off_time ?? '00:00:00'
                ];
            }
        }
        
        // Unique available days
        $available_days = json_encode(array_values(array_unique($allDays)));
        $slotsByDayJson = json_encode($slotsByDay);
        $cart_group_ids = \App\CPU\CartManager::get_cart_group_ids();

        $choosen_shipping_date = \App\Model\CartShipping::whereIn('cart_group_id', $cart_group_ids)->first();
        
    ?>

    
    <!-- Main Content -->
    <main class="main-content d-flex flex-column gap-3 py-3 mb-5">
        <div class="container">
            <h4 class="text-center mb-3">{{ translate('Payment_Details') }}</h4>

            <div class="row">
                <div class="col-lg-8 mb-3 mb-lg-0">
                    <div class="card h-100">
                        <div class="card-body  px-sm-4">
                            <div class="d-flex justify-content-center mb-30">
                                <ul class="cart-step-list">
                                    <li class="done"><span><i class="bi bi-check2"></i></span> {{ translate('cart') }}</li>
                                    <li class="done"><span><i class="bi bi-check2"></i></span> {{ translate('Shipping_Details') }}</li>
                                    <li class="current"><span><i class="bi bi-check2"></i></span> {{ translate('payment') }}</li>
                                </ul>
                            </div>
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
                                                    {{ isset($cart->self_shipping_type) && $cart->self_shipping_type == 'self_pickup' ? 'checked' : '' }}>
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
                                                    {{ isset($cart->self_shipping_type) && $cart->self_shipping_type == 'delivery' ? 'checked' : '' }}>
                                                <label class="form-check-label fw-semibold ms-2" for="shipping_type_of_two" style="color: {{ $web_config['primary_color'] }};">
                                                    {{ \App\CPU\translate('Delivery') }}
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            @if($area_wise_time_slots == 1)
                            <h5 class="mb-4">{{ translate('Delivery_Slot') }}</h5>
                            
                            <div class="row" {{ isset($choosen_shipping_date->express_delivery) && $choosen_shipping_date->express_delivery == 1 ? 'disabled' : '' }}>
                                <div class="col-sm-6">
                                    <div class="form-group mb-3">
                                        <label for="beautiful-datepicker">{{ translate('Delivery Date') }}</label>
                                        <input type="text" id="beautiful-datepicker" class="datepicker-input" placeholder="Pick a date">
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group mb-3">
                                        <label for="delivery_time_slot">{{ translate('Time Slot') }}</label>
                                        <select name="delivery_time_slot" onchange="set_delivery_time(this.value, 'all_cart_group')" id="delivery_time_slot"  class="form-control select_picker select2">
                                            <option value="">{{ translate('Pick a Time Slot') }}</option>
                                            @foreach ($timeSlots as $slot)
                                            <option value="{{$slot->id}}">{{$slot->start_time}} - {{$slot->end_time}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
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
    
                            
                            <h5 class="mb-4">{{ translate('Payment_Information') }}</h5>

                            <div class="mb-30">
                                <ul class="option-select-btn flex-wrap gap-3">
                                    @if($final_grand_total <= $loyalty_total_amount)
                                    <li>
                                        <form action="{{route('loyalty-payment-checkout-complete')}}" method="get" onsubmit="disableButton(this)">
                                            <label>
                                                <input type="hidden" name="payment_method" value="loyalty">
                                                <button type="submit" class="payment-method d-flex border-0 align-iems-center gap-3">
                                                    <img width="32" src="{{ theme_asset('assets/img/icons/loyalty.png') }}" class="dark-support" alt="">
                                                    <span class="">{{ translate('place_order') }}</span>
                                                </button>
                                            </label>
                                        </form>
                                    </li>
                                    @endif
                                    @if(!$cod_not_show && $cash_on_delivery['status'] && (($self_pickup_cod_payment_toggle==1 && $cart->self_shipping_type == 'self_pickup')||($cart->self_shipping_type == 'delivery')) && $final_grand_total > $loyalty_total_amount)
                                    <li>
                                        <form action="{{route('checkout-complete')}}" method="get" onsubmit="disableButton(this)">
                                            <label>
                                                <input type="hidden" name="payment_method" value="cash_on_delivery">
                                                <button type="submit" class="payment-method d-flex border-0 align-iems-center gap-3" @if($total_amount > $cod_limit_order_amount && $cod_limit_order_amount != 0) disabled @endif>
                                                    <img width="32" src="{{ theme_asset('assets/img/icons/cash-on.png') }}" class="dark-support" alt="">
                                                    <span class="">{{ translate('Cash_on_Delivery') }}</span>
                                                </button>
                                            </label>
                                            {{-- Show message if COD not allowed --}}
                                            @if($total_amount > $cod_limit_order_amount && $cod_limit_order_amount != 0)
                                                <div class="alert alert-warning mt-2 py-1 px-2 rounded" style="font-size: 13px;">
                                                    💡 {{ translate('COD limit up to') }} <strong>{{ App\CPU\Helpers::set_symbol($cod_limit_order_amount) }}</strong> {{ translate('only') }}
                                                </div>
                                            @endif
                                        </form>
                                    </li>
                                    @endif
                                    @if ($digital_payment['status']==1  && $final_grand_total > $loyalty_total_amount)
                                        @if($wallet_status==1)
                                        @php($cart=\App\CPU\CartManager::get_cart())
                                        @php($wallet_selection_amount=$cart->first()->wallet_amount)
                                        @php($wallet_selection_status=$cart->first()->wallet_status)
                                        @if($wallet_selection_amount <= 0)
                                        <li>
                                            <label class="digital_payment">
                                                <button class="payment-method d-flex align-iems-center border-0 gap-3" type="submit" data-bs-toggle="modal" data-bs-target="#wallet_submit_button">
                                                    <img width="30" src="{{ theme_asset('assets/img/icons/wallet.png') }}" class="dark-support" alt="">
                                                    <span class="">{{ translate('wallet') }}</span>
                                                </button>
                                            </label>
                                        </li>
                                        @endif
                                        @endif
                                    @endif
                                    <!--Digital payment start-->
                                    @if ($digital_payment['status']==1  && $final_grand_total > $loyalty_total_amount)
                                            <li>
                                                <label id="digital_payment_btn">
                                                    <input type="hidden">
                                                    <span class="payment-method d-flex align-iems-center gap-3">
                                                    <img width="30" src="{{ theme_asset('assets/img/icons/degital-payment.png') }}" class="dark-support" alt="">
                                                    <span class="">{{ translate('Online_Payment') }}</span>
                                                </span>
                                                </label>
                                            </li>


                                        @if(isset($offline_payment) && $offline_payment['status'])
                                        <li>
                                            <form action="{{route('offline-payment-checkout-complete')}}" method="get" class="digital_payment d--none">
                                                <label>
                                                    <input type="hidden" name="weight" >
                                                    <span class="payment-method d-flex align-iems-center gap-3" data-bs-toggle="modal" data-bs-target="#offline_payment_submit_button">
                                                        <img width="100" src="{{ theme_asset('assets/img/payment/pay-offline.png') }}" class="dark-support" alt="">
                                                    </span>
                                                </label>
                                            </form>
                                        </li>
                                        @endif

                                        @if($ssl_commerz_payment['status'])
                                        <li>
                                            <form action="{{ url('/pay-ssl') }}" method="post" class="digital_payment d--none">
                                                @csrf
                                                <label>
                                                    <button class="payment-method border-0 d-flex align-iems-center gap-3">
                                                        <img width="100" src="{{ theme_asset('assets/img/payment/sslcomz.png') }}" class="dark-support" alt="">
                                                    </button>
                                                </label>
                                            </form>
                                        </li>
                                        @endif

                                        @if($paypal['status'])
                                        <li>
                                            <form action="{{route('pay-paypal')}}" method="post" id="payment-form" class="digital_payment d--none">
                                                @csrf
                                                <label>
                                                    <button class="payment-method border-0 d-flex align-iems-center gap-3">
                                                        <img width="90" src="{{ theme_asset('assets/img/payment/paypal.png') }}" class="dark-support" alt="">
                                                    </button>
                                                </label>
                                            </form>
                                        </li>
                                        @endif

                                        @if($stripe['status'])
                                        <li>
                                            <label class="digital_payment d--none">
                                                <button class="payment-method border-0 d-flex align-iems-center gap-3" type="button" id="checkout-button">
                                                    <img width="70" src="{{ theme_asset('assets/img/payment/stripe.png') }}" class="dark-support" alt="">
                                                </button>
                                            </label>
                                        </li>
                                        @endif

                                        @if(isset($inr) && isset($usd) && $razor_pay['status'])
                                        <li>
                                            <form action="{!! route('payment-razor') !!}" method="post" id="payment-form" class="digital_payment d--none">
                                                @csrf
                                                <script src="https://checkout.razorpay.com/v1/checkout.js"
                                                    data-key="{{ \Illuminate\Support\Facades\Config::get('razor.razor_key') }}"
                                                    data-amount="{{(round(\App\CPU\Convert::usdToinr($amount)))*100}}"
                                                    data-buttontext="Pay {{(\App\CPU\Convert::usdToinr($amount))*100}} INR"
                                                    data-name="{{\App\Model\BusinessSetting::where(['type'=>'company_name'])->first()->value}}"
                                                    data-description=""
                                                    data-image="{{asset('storage/app/public/company/'.\App\Model\BusinessSetting::where(['type'=>'company_web_logo'])->first()->value)}}"
                                                    data-prefill.name="{{auth('customer')->user()->f_name}}"
                                                    data-prefill.email="{{auth('customer')->user()->email}}"
                                                    data-theme.color="{{ $web_config['primary_color'] }}">
                                                </script>
                                                <label>
                                                    <button class="payment-method border-0 d-flex align-iems-center gap-3" type="button" onclick="$('.razorpay-payment-button').click()">
                                                        <img width="100" src="{{ theme_asset('assets/img/payment/razor.png') }}" class="dark-support" alt="">
                                                    </button>
                                                </label>
                                            </form>
                                        </li>
                                        @endif

                                        @if($paystack['status'])
                                        <li>
                                            <form method="POST" action="{{ route('paystack-pay') }}" accept-charset="UTF-8" role="form" class="digital_payment d--none">
                                                @csrf
                                                <input type="hidden" name="email"
                                                       value="{{auth('customer')->user()->email}}"> {{-- required --}}
                                                <input type="hidden" name="orderID"
                                                       value="{{session('cart_group_id')}}">
                                                <input type="hidden" name="amount"
                                                       value="{{\App\CPU\Convert::usdTozar($amount*100)}}"> {{-- required in kobo --}}
                                                <input type="hidden" name="quantity" value="1">
                                                <input type="hidden" name="currency"
                                                       value="{{\App\CPU\Helpers::currency_code()}}">
                                                <input type="hidden" name="metadata"
                                                       value="{{ json_encode($array = ['key_name' => 'value',]) }}"> {{-- For other necessary things you want to add to your payload. it is optional though --}}
                                                <input type="hidden" name="reference"
                                                       value="{{ Paystack::genTranxRef() }}"> {{-- required --}}

                                                <label>
                                                    <button class="payment-method border-0 d-flex align-iems-center gap-3" type="submit">
                                                        <img width="100" src="{{ theme_asset('assets/img/payment/paystack.png') }}" class="dark-support" alt="">
                                                    </button>
                                                </label>
                                            </form>
                                        </li>
                                        @endif

                                        @if(isset($myr) && isset($usd) && $senang_pay['status'])
                                                @php($user=auth('customer')->user())
                                                @php($secretkey = $senang_pay['secret_key'])
                                                @php($data = new \stdClass())
                                                @php($data->merchantId = $senang_pay['merchant_id'])
                                                @php($data->detail = 'payment')
                                                @php($data->order_id = session('cart_group_id'))
                                                @php($data->amount = \App\CPU\Convert::usdTomyr($amount))
                                                @php($data->name = $user->f_name.' '.$user->l_name)
                                                @php($data->email = $user->email)
                                                @php($data->phone = $user->phone)
                                                @php($data->hashed_string = md5($secretkey . urldecode($data->detail) . urldecode($data->amount) . urldecode($data->order_id)))
                                            <li>
                                                <form name="order" method="post" class="digital_payment d--none" action="https://{{env('APP_MODE')=='live'?'app.senangpay.my':'sandbox.senangpay.my'}}/payment/{{$senang_pay['merchant_id']}}">
                                                    <input type="hidden" name="detail" value="{{$data->detail}}">
                                                    <input type="hidden" name="amount" value="{{$data->amount}}">
                                                    <input type="hidden" name="order_id" value="{{$data->order_id}}">
                                                    <input type="hidden" name="name" value="{{$data->name}}">
                                                    <input type="hidden" name="email" value="{{$data->email}}">
                                                    <input type="hidden" name="phone" value="{{$data->phone}}">
                                                    <input type="hidden" name="hash" value="{{$data->hashed_string}}">

                                                    <label>
                                                        <button class="payment-method border-0 d-flex align-iems-center gap-3" type="submit" id="checkout-button">
                                                            <img width="100" src="{{ theme_asset('assets/img/payment/senangpay.png') }}" class="dark-support" alt="">
                                                        </button>
                                                    </label>
                                                </form>
                                            </li>
                                        @endif

                                        @if($paymob_accept['status'])
                                            <li>
                                                <form method="POST" id="payment-form-paymob" class="digital_payment d--none" action="{{route('paymob-credit')}}">
                                                    @csrf
                                                    <label>
                                                        <button class="payment-method border-0 d-flex align-iems-center gap-3" type="submit" id="checkout-button">
                                                            <img width="100" src="{{ theme_asset('assets/img/payment/paymob.png') }}" class="dark-support" alt="">
                                                        </button>
                                                    </label>
                                                </form>
                                            </li>
                                        @endif

                                        @if(isset($bkash)  && $bkash['status'])
                                            <li>
                                                <form method="POST" id="payment-form-paymob" action="{{route('paymob-credit')}}" class="digital_payment d--none">
                                                    @csrf
                                                    <label>
                                                        <a class="payment-method border-0 d-flex align-iems-center gap-3" href="{{route('bkash-make-payment')}}">
                                                            <img width="70" src="{{ theme_asset('assets/img/payment/bkash.png') }}" class="dark-support" alt="">
                                                        </a>
                                                    </label>
                                                </form>
                                            </li>
                                        @endif
                                        
                                        @if(isset($adcb)  && $adcb['status'])
                                            <li>
                                                <form method="POST" id="payment-form-paymob" action="{{route('paymob-credit')}}" class="digital_payment d--none">
                                                    @csrf
                                                    <label>
                                                        <a class="payment-method border-0 d-flex align-iems-center gap-3" href="{{route('adcb-make-payment')}}">
                                                            <img width="70" src="{{ theme_asset('assets/img/payment/creditanddebit.png') }}" class="dark-support" alt="">
                                                            <span class="">{{ translate('Credit/Debit Card') }}</span>
                                                        </a>
                                                    </label>
                                                </form>
                                            </li>
                                        @endif

                                        @if(isset($paytabs)  && $paytabs['status'])
                                            <li>
                                                <label class="digital_payment d--none">
                                                    <a class="payment-method border-0 d-flex align-iems-center gap-3" onclick="location.href='{{route('paytabs-payment')}}'">
                                                        <img width="90" src="{{ theme_asset('assets/img/payment/paytabs.png') }}" class="dark-support" alt="">
                                                    </a>
                                                </label>
                                            </li>
                                        @endif

                                        @if(isset($mercadopago) && $mercadopago['status'])
                                            <li>
                                                <label class="digital_payment d--none">
                                                    <a class="payment-method border-0 d-flex align-iems-center gap-3" onclick="location.href='{{route('mercadopago.index')}}'">
                                                        <img width="100" src="{{ theme_asset('assets/img/payment/MercadoPago_(Horizontal).svg') }}" class="dark-support" alt="">
                                                    </a>
                                                </label>
                                            </li>
                                        @endif

                                        @if(isset($flutterwave) && $flutterwave['status'])
                                            <li>
                                                <form method="POST" action="{{ route('flutterwave_pay') }}" class="digital_payment d--none">
                                                    @csrf
                                                    <label>
                                                        <button type="submit" class="payment-method border-0 d-flex align-iems-center gap-3">
                                                            <img width="100" src="{{ theme_asset('assets/img/payment/fluterwave.png') }}" class="dark-support" alt="">
                                                        </button>
                                                    </label>
                                                </form>
                                            </li>
                                        @endif

                                        @if(isset($paytm) && $paytm['status'])
                                            <li>
                                                <label class="digital_payment d--none">
                                                    <a class="payment-method border-0 d-flex align-iems-center gap-3" onclick="location.href='{{route('paytm-payment')}}'">
                                                        <img width="100" src="{{ theme_asset('assets/img/payment/paytm.png') }}" class="dark-support" alt="">
                                                    </a>
                                                </label>
                                            </li>
                                        @endif

                                        @if(isset($liqpay) && $liqpay['status'])
                                            <li>
                                                <label class="digital_payment d--none">
                                                    <a class="payment-method border-0 d-flex align-iems-center gap-3" onclick="location.href='{{route('liqpay-payment')}}'">
                                                        <img width="100" src="{{ theme_asset('assets/img/payment/liqpay4.png') }}" class="dark-support" alt="">
                                                    </a>
                                                </label>
                                            </li>
                                        @endif
                                        
                                        @if(isset($network) && $network['status'])
                                            <li>
                                                <label class="digital_payment d--none">
                                                    <a class="payment-method border-0 d-flex align-iems-center gap-3" onclick="location.href='{{route('network-payment')}}'">
                                                        <img width="100" src="{{ theme_asset('assets/img/payment/network_payment.png') }}" class="dark-support" alt="">
                                                    </a>
                                                </label>
                                            </li>
                                        @endif
                                        
                                        @if(isset($phonepe) && $phonepe['status'])
                                             <li>
                                                <label class="digital_payment d--none">
                                                    <a class="payment-method border-0 d-flex align-iems-center gap-3" onclick="location.href='{{route('phonepe-payment')}}'">
                                                        <img width="100" src="{{asset('public/assets/front-end/img/phonepe.png')}}" class="dark-support" alt="">
                                                    </a>
                                                </label>
                                            </li>
                                        @endif
                                        
                                        @if(isset($hdfc_smart_hub) && $hdfc_smart_hub['status'])
                                             <li>
                                                <label class="digital_payment d--none">
                                                    <a class="payment-method border-0 d-flex align-iems-center gap-3" onclick="location.href='{{route('hdfc.smart-hub.payment')}}'">
                                                        <img width="100" src="{{asset('public/assets/front-end/img/hdfc_smart_hub.png')}}" class="dark-support" alt="">
                                                    </a>
                                                </label>
                                            </li>
                                        @endif
                                        
                                        

                                    @endif
                                    <!--Digital payment end-->
                                </ul>



                            <!--Modal payment start-->

                            @if ($digital_payment['status']==1)
                                @if($wallet_status==1)
                                    <!-- wallet modal -->
                                    <div class="modal fade" id="wallet_submit_button">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="exampleModalLongTitle">{{\App\CPU\translate('wallet_payment')}}</h5>
                                                    <button type="button" class="btn-close outside" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                @php($customer_balance = auth('customer')->user()->wallet_balance)
                                                @php($remain_balance = $customer_balance - $amount)
                                                <form action="{{route('checkout-complete-wallet')}}" method="get" class="needs-validation" onsubmit="disableButton(this)">
                                                    @csrf
                                                    <div class="modal-body">
                                                        <div class="form-row">
                                                            <div class="form-group col-12">
                                                                <label for="">{{\App\CPU\translate('your_current_balance')}}</label>
                                                                <input class="form-control" type="text" value="{{\App\CPU\Helpers::currency_converter($customer_balance)}}" readonly>
                                                            </div>
                                                        </div>

                                                        <div class="form-row">
                                                            <div class="form-group col-12">
                                                                <label for="">{{\App\CPU\translate('order_amount')}}</label>
                                                                <input class="form-control" type="text" value="{{\App\CPU\Helpers::currency_converter($amount)}}" readonly>
                                                            </div>
                                                        </div>
                                                        <div class="form-row">
                                                            <div class="form-group col-12">
                                                                <label for="">{{\App\CPU\translate('remaining_balance')}}</label>
                                                                <input class="form-control" type="text" value="{{\App\CPU\Helpers::currency_converter($remain_balance)}}" readonly>
                                                                @if ($remain_balance<0)
                                                                    <label class="__color-crimson">{{\App\CPU\translate('you do not have sufficient balance for pay this order!!')}}</label>
                                                                @endif
                                                            </div>
                                                        </div>

                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="update_cart_button fs-16 btn btn-secondary" data-bs-dismiss="modal" aria-label="Close">{{\App\CPU\translate('close')}}</button>
                                                        <button type="submit" class="update_cart_button fs-16 btn btn-primary" {{$remain_balance>0? '':'disabled'}}>{{\App\CPU\translate('submit')}}</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <!-- offline payment modal -->
                                @if(isset($offline_payment) && $offline_payment['status'])
                                    <div class="modal fade" id="offline_payment_submit_button">
                                        <div class="modal-dialog modal-dialog-centered" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="exampleModalLongTitle">{{\App\CPU\translate('offline_payment')}}</h5>
                                                    <button type="button" class="btn-close outside" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form action="{{route('offline-payment-checkout-complete')}}" method="post" class="needs-validation" onsubmit="disableButton(this)">
                                                    @csrf
                                                    <div class="modal-body">
                                                        <div class="form-row">
                                                            <div class="form-group col-12">
                                                                <label for="">{{\App\CPU\translate('payment_by')}}</label>
                                                                <input class="form-control" type="text" name="payment_by" required>
                                                            </div>
                                                        </div>
                                                        <div class="form-row">
                                                            <div class="form-group col-12">
                                                                <label for="">{{\App\CPU\translate('transaction_ID')}}</label>
                                                                <input class="form-control" type="text" name="transaction_ref" required>
                                                            </div>
                                                        </div>
                                                        <div class="form-row">
                                                            <div class="form-group col-12">
                                                                <label for="">{{\App\CPU\translate('payment_note')}}</label>
                                                                <textarea name="payment_note" id="" class="form-control"></textarea>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <input type="hidden" value="offline_payment" name="payment_method">
                                                        <button type="button" class="update_cart_button fs-16 btn btn-secondary" data-dismiss="modal">{{\App\CPU\translate('close')}}</button>
                                                        <button type="submit" class="update_cart_button fs-16 btn btn-primary">{{\App\CPU\translate('submit')}}</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endif
                            <!--Modal payment end-->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order summery Content -->
                @include('theme-views.partials._order-summery')

            </div>
        </div>
    </main>
    <!-- End Main Content -->
    
@endsection

@push('script')

    <script type="text/javascript">
        // Create an instance of the Stripe object with your publishable API key
        var stripe = Stripe('{{$stripe['published_key']}}');
        var checkoutButton = document.getElementById("checkout-button");
        checkoutButton.addEventListener("click", function () {
            fetch("{{route('pay-stripe')}}", {
                method: "GET",
            }).then(function (response) {
                console.log(response)
                return response.text();
            }).then(function (session) {
                /*console.log(JSON.parse(session).id)*/
                return stripe.redirectToCheckout({sessionId: JSON.parse(session).id});
            }).then(function (result) {
                if (result.error) {
                    alert(result.error.message);
                }
            }).catch(function (error) {
                console.error("{{\App\CPU\translate('Error')}}:", error);
            });
        });
    </script>

    <script>
        setTimeout(function () {
            $('.stripe-button-el').hide();
            $('.razorpay-payment-button').hide();
        }, 10)
    </script>

    <script type="text/javascript">
        function click_if_alone() {
            let total = $('.checkout_details .click-if-alone').length;
            if (Number.parseInt(total) < 2) {
                $('.click-if-alone').click()
                $('.checkout_details').html(`
                    <div style="text-align: center; padding: 20px;">
                        <div class="loading-spinner"></div>
                        <h2 style="color: #28a745; font-family: Arial, sans-serif;">{{\App\CPU\translate('Redirecting to the payment')}}...</h2>
                        <p style="color: #555;">Please wait while we securely process your payment.</p>
                    </div>
                    <style>
                        .loading-spinner {
                            width: 50px;
                            height: 50px;
                            border: 5px solid #f3f3f3;
                            border-top: 5px solid #28a745;
                            border-radius: 50%;
                            animation: spin 1s linear infinite;
                            margin: 15px auto;
                        }
                        @keyframes spin {
                            0% { transform: rotate(0deg); }
                            100% { transform: rotate(360deg); }
                        }
                    </style>
                `);

            }
        }
        click_if_alone();

        $('#digital_payment_btn').on('click', function (){
            debugger;
            
            // Pass PHP variables safely to JavaScript
            const areaWiseTimeSlots = @json($area_wise_time_slots);
            const choosenShippingDate = @json($choosen_shipping_date);
        
            if (areaWiseTimeSlots && choosenShippingDate?.express_delivery == 0) {
                let value = document.getElementById('beautiful-datepicker').value;
                let delivery_time_slot = document.getElementById('delivery_time_slot').value;
        
                if (!value) {
                    toastr.error("Select Delivery Date", {
                        closeButton: true,
                        progressBar: true
                    });
                    return false;
                }
        
                if (!delivery_time_slot) {
                    toastr.error("Select Delivery Time", {
                        closeButton: true,
                        progressBar: true
                    });
                    return false;
                }
            }

            $('.digital_payment').slideToggle('slow');
            // $(this).toggleClass('arrow-up');
        });
    </script>
   <script>
document.addEventListener("DOMContentLoaded", function () {
    let availableDays = {!! $available_days !!}; // PHP to JS conversion
    let slotsByDay = {!! $slotsByDayJson !!}; // PHP to JS conversion

    // Server time passed from backend (declared above or here again if needed)
    const serverTime = new Date("{!! now()->format('Y-m-d H:i:s') !!}");

    console.log("Available Days:", availableDays);
    console.log("Slots By Day:", slotsByDay);
    console.log("Server Time:", serverTime);

    // Initialize datepicker
    flatpickr("#beautiful-datepicker", {
        dateFormat: "F j, Y",
        minDate: {!! ($shippingAddress['area'] == 'Dubai' || $self_pick_up_type == 'self_pickup') ? 'new Date()' : 'new Date().fp_incr(1)' !!},
        maxDate: {!! $self_pick_up_type == 'self_pickup' ? 'new Date().fp_incr(1)' : 'new Date().fp_incr(30)' !!},
        disableMobile: true,
        animate: true,
        enable: [
            function (date) {
                let dayName = date.toLocaleDateString("en-US", { weekday: "long" });
                return availableDays.includes(dayName);
            }
        ],
        onChange: function (selectedDates, dateStr) {
            updateTimeSlots(dateStr);
        }
    });

    function updateTimeSlots(selectedDate) {
        let delivery_date = formatDate(new Date(selectedDate));
        if (delivery_date) {
            set_delivery_date(delivery_date, "all_cart_group");
        }

        let dayName = new Date(selectedDate).toLocaleDateString("en-US", { weekday: "long" });
        let timeSlotDropdown = document.getElementById("delivery_time_slot");
        timeSlotDropdown.innerHTML = "";
        
        // 🔹 Add default "Pick a slot"
        let defaultOption = document.createElement("option");
        defaultOption.value = "";
        defaultOption.textContent = "Pick a slot";
        defaultOption.selected = true;
        defaultOption.disabled = true;
        timeSlotDropdown.appendChild(defaultOption);

        let selectedDateObj = new Date(selectedDate);

        let isToday = selectedDateObj.toDateString() === serverTime.toDateString();
        let tomorrow = new Date(serverTime);
        tomorrow.setDate(tomorrow.getDate() + 1);
        let isTomorrow = selectedDateObj.toDateString() === tomorrow.toDateString();

        let available = false;

        if (slotsByDay[dayName]) {
            slotsByDay[dayName].forEach(slot => {
                let slotStartTime = new Date(`${selectedDate} ${slot.start_time}`);
                let slotEndTime = new Date(`${selectedDate} ${slot.end_time}`);

                // Parse cutoff time
                let [cutoffHours, cutoffMinutes, cutoffSeconds] = slot.cut_off_time.split(':').map(Number);
                let totalCutoffMinutes = (cutoffHours * 60) + cutoffMinutes + Math.round(cutoffSeconds / 60);
                let cutoffTime = new Date(slotStartTime.getTime() - totalCutoffMinutes * 60000);

                let showSlot = false;
                if (isToday) {
                    if (serverTime < cutoffTime && slotStartTime > serverTime) {
                        showSlot = true;
                    }
                } else if (isTomorrow) {
                    if (serverTime < cutoffTime) {
                        showSlot = true;
                    }
                } else {
                    showSlot = true;
                }

                if (showSlot) {
                    let option = document.createElement("option");
                    option.value = slot.id;
                    option.textContent = `${slot.start_time} - ${slot.end_time}`;
                    timeSlotDropdown.appendChild(option);
                    available = true;
                }
            });

            if (!available) {
                timeSlotDropdown.innerHTML = ""; // clear all
                let option = document.createElement("option");
                option.value = "";
                option.textContent = "No time slots available";
                option.disabled = true;
                option.selected = true;
                timeSlotDropdown.appendChild(option);
            } else {
                let time_slot_id = timeSlotDropdown.value || "";
                if (time_slot_id) {
                    set_delivery_time(time_slot_id, "all_cart_group");
                }
            }
        }
    }
});

function formatDate(date) {
    let year = date.getFullYear();
    let month = ("0" + (date.getMonth() + 1)).slice(-2);
    let day = ("0" + date.getDate()).slice(-2);
    return `${year}-${month}-${day}`;
}
</script>

        <script>
            function disableButton(form) {
                // let value = document.getElementById('beautiful-datepicker').value;
                // let delivery_time_slot = document.getElementById('delivery_time_slot').value;
                
                // if (!value) { // Check if the value is empty
                //     toastr.error("Select Delivery Date", {
                //         closeButton: true,
                //         progressBar: true
                //     });
                //     return false;
                // }
                
                // if (!delivery_time_slot) { // Check if the time slot is empty
                //     toastr.error("Select Delivery Time", {
                //         closeButton: true,
                //         progressBar: true
                //     });
                //     return false;
                // }
                // Pass PHP variables safely to JavaScript
                const areaWiseTimeSlots = @json($area_wise_time_slots);
                const choosenShippingDate = @json($choosen_shipping_date);
            
                if (areaWiseTimeSlots && choosenShippingDate?.express_delivery == 0) {
                    let value = document.getElementById('beautiful-datepicker').value;
                    let delivery_time_slot = document.getElementById('delivery_time_slot').value;
            
                    if (!value) {
                        toastr.error("Select Delivery Date", {
                            closeButton: true,
                            progressBar: true
                        });
                        return false;
                    }
            
                    if (!delivery_time_slot) {
                        toastr.error("Select Delivery Time", {
                            closeButton: true,
                            progressBar: true
                        });
                        return false;
                    }
                }
                const button = form.querySelector('button[type="submit"]');
                button.disabled = true;
                setTimeout(() => {
                    button.disabled = false;
                }, 10000); // 10 seconds
            }
        </script>
        
        <script>
             $('#wallet_submit_button').on('show.bs.modal', function (e) {
                const areaWiseTimeSlots = @json($area_wise_time_slots);
                const choosenShippingDate = @json($choosen_shipping_date);
            
                if (areaWiseTimeSlots && choosenShippingDate?.express_delivery == 0) {
                  const dateVal = $.trim($('#beautiful-datepicker').val());
                  const timeVal = $.trim($('#delivery_time_slot').val());
                
                  if (!dateVal) {
                    toastr.error("Select Delivery Date", { closeButton: true, progressBar: true });
                    e.preventDefault(); // cancel opening
                    return;
                  }
                  if (!timeVal) {
                    toastr.error("Select Delivery Time", { closeButton: true, progressBar: true });
                    e.preventDefault(); // cancel opening
                    return;
                  }
                }
            });
        </script>

@endpush
