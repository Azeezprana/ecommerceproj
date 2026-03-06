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
        $self_pickup = \App\CPU\Helpers::get_business_settings('self_pickup');
        $free_shipping_limit_cost = \App\CPU\Helpers::get_business_settings('free_delivery_order_amount');
        $grand_total = \App\CPU\CartManager::cart_grand_total_without_shipping_cost();
        $total_amount = \App\CPU\BackEndHelper::usd_to_currency($grand_total - (session()->has('coupon_discount') ? session('coupon_discount') : 0));
        $shippingAddress = App\Model\ShippingAddress::where('id', session('address_id'))->first();
        $cart = \App\Model\Cart::where(['customer_id' => auth('customer')->id()])->first();
        $timeSlots = App\Model\TimeSlot::where('time_slot_type',$cart->self_shipping_type == 'self_pickup' ? 'self_pickup' : 'customer')->whereNotNull('area')->where('area', $shippingAddress['area'])->get();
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
                            @if ($self_pickup == 1)
                                <h5 class="mb-4">{{ translate('Delivery_Type') }}</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3 d-flex align-items-center">
                                        <div class="form-check">
                                            <input type="radio" class="form-check-input" 
                                                style="color: {{ $web_config['primary_color'] }};" 
                                                value="self_pickup" 
                                                name="shipping_type_of" 
                                                onchange="self_picking_type(this.value,'all_cart_group')" 
                                                id="shipping_type_of_one"
                                                {{ isset($cart->self_shipping_type) && $cart->self_shipping_type == 'self_pickup' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="shipping_type_of_one">
                                                {{ \App\CPU\translate('Self Pickup') }}
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3 d-flex align-items-center">
                                        <div class="form-check">
                                            <input type="radio" class="form-check-input" 
                                                style="color: {{ $web_config['primary_color'] }};" 
                                                value="delivery" 
                                                name="shipping_type_of" 
                                                onchange="self_picking_type(this.value,'all_cart_group')" 
                                                id="shipping_type_of_two"
                                                {{ isset($cart->self_shipping_type) && $cart->self_shipping_type == 'delivery' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="shipping_type_of_two">
                                                {{ \App\CPU\translate('Delivery') }}
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            
                            @endif
                            @if($area_wise_time_slots == 1)
                            <h5 class="mb-4">{{ translate('Delivery_Slot') }}</h5>
                            
                            <div class="row">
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
                                            @foreach ($timeSlots as $slot)
                                            <option value="{{$slot->id}}">{{$slot->start_time}} - {{$slot->end_time}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            @endif
                            
    
                            
                            <h5 class="mb-4">{{ translate('Payment_Information') }}</h5>

                            <div class="mb-30">
                                <ul class="option-select-btn flex-wrap gap-3">
                                    @if(!$cod_not_show && $cash_on_delivery['status'])
                                    <li>
                                        <form action="{{route('checkout-complete')}}" method="get" onsubmit="disableButton(this)">
                                            <label>
                                                <input type="hidden" name="payment_method" value="cash_on_delivery">
                                                <button type="submit" class="payment-method d-flex border-0 align-iems-center gap-3">
                                                    <img width="32" src="{{ theme_asset('assets/img/icons/cash-on.png') }}" class="dark-support" alt="">
                                                    <span class="">{{ translate('Cash_on_Delivery') }}</span>
                                                </button>
                                            </label>
                                        </form>
                                    </li>
                                    @endif
                                    @if ($digital_payment['status']==1)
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
                                    @if ($digital_payment['status']==1)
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
                                                        <button type="button" class="update_cart_button fs-16 btn btn-secondary"  data-bs-dismiss="modal" aria-label="Close">{{\App\CPU\translate('close')}}</button>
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
                                                <form action="{{route('offline-payment-checkout-complete')}}" method="post" class="needs-validation">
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
            let value = document.getElementById('beautiful-datepicker').value;
            let delivery_time_slot = document.getElementById('delivery_time_slot').value;
            
            if (!value) { // Check if the value is empty
                toastr.error("Select Delivery Date", {
                    closeButton: true,
                    progressBar: true
                });
                return false;
            }
            
            if (!delivery_time_slot) { // Check if the time slot is empty
                toastr.error("Select Delivery Time", {
                    closeButton: true,
                    progressBar: true
                });
                return false;
            }

            $('.digital_payment').slideToggle('slow');
            // $(this).toggleClass('arrow-up');
        });
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            let availableDays = {!! $available_days !!}; // PHP to JS conversion
            let slotsByDay = {!! $slotsByDayJson !!}; // PHP to JS conversion
        
            console.log("Available Days:", availableDays);
            console.log("Slots By Day:", slotsByDay);
        
            // Initialize datepicker
            flatpickr("#beautiful-datepicker", {
                dateFormat: "F j, Y",
                minDate: "{{$shippingAddress['area'] == 'Dubai'}}" ? new Date() : new Date().fp_incr(1),
                disableMobile: true,
                animate: true,
                enable: [
                    function(date) {
                        let dayName = date.toLocaleDateString("en-US", { weekday: "long" });
                        return availableDays.includes(dayName);
                    }
                ],
                onChange: function(selectedDates, dateStr) {
                    updateTimeSlots(dateStr);
                }
            });
        
            function updateTimeSlots(selectedDate) {
            debugger;
            let delivery_date = formatDate(new Date(selectedDate));
            if (delivery_date) {
                set_delivery_date(delivery_date, "all_cart_group");
            }
        
            let dayName = new Date(selectedDate).toLocaleDateString("en-US", { weekday: "long" });
            let timeSlotDropdown = document.getElementById("delivery_time_slot");
            
            // Clear existing options
            timeSlotDropdown.innerHTML = "";
           
            let selectedDateObj = new Date(selectedDate);
            let currentDate = new Date();
            
            let isToday =
                selectedDateObj.getFullYear() === currentDate.getFullYear() &&
                selectedDateObj.getMonth() === currentDate.getMonth() &&
                selectedDateObj.getDate() === currentDate.getDate();
            let currentTime = new Date();
        
            if (slotsByDay[dayName]) {
                slotsByDay[dayName].forEach(slot => {
                    let slotStartTime = new Date(selectedDate+' '+slot.start_time);
                    let slotEndTime = new Date(selectedDate+' '+slot.end_time);
        
                    // Parse cutoff time as total minutes
                    let [cutoffHours, cutoffMinutes, cutoffSeconds] = slot.cut_off_time.split(':').map(Number);
                    let totalCutoffMinutes = (cutoffHours * 60) + cutoffMinutes + Math.round(cutoffSeconds / 60);
                    let cutoffTime = new Date(slotEndTime.getTime() - totalCutoffMinutes * 60000);
                    
                    if (isToday) {
                        // Show only slots that haven't reached cutoff and haven't passed
                        if (slotStartTime < cutoffTime && currentTime < cutoffTime) {
                            let option = document.createElement("option");
                            option.value = slot.id;
                            option.textContent = `${slot.start_time} - ${slot.end_time}`;
                            timeSlotDropdown.appendChild(option);
                        }
                    } else {
                        // Show all future slots
                        let option = document.createElement("option");
                        option.value = slot.id;
                        option.textContent = `${slot.start_time} - ${slot.end_time}`;
                        timeSlotDropdown.appendChild(option);
                    }
                });
        
                let time_slot_id = timeSlotDropdown.value || "";
                if (time_slot_id) {
                    set_delivery_time(time_slot_id, "all_cart_group");
                }
            }
        }

        });
        
        function formatDate(date) {
            let year = date.getFullYear();
            let month = ("0" + (date.getMonth() + 1)).slice(-2); // Month is 0-indexed, so add 1
            let day = ("0" + date.getDate()).slice(-2); // Ensure 2 digits for day
    
            return `${year}-${month}-${day}`; // Format as YYYY-MM-DD
        }

        </script>
        
        <script>
            function disableButton(form) {
                const button = form.querySelector('button[type="submit"]');
                button.disabled = true;
                setTimeout(() => {
                    button.disabled = false;
                }, 10000); // 10 seconds
            }
        </script>

@endpush
