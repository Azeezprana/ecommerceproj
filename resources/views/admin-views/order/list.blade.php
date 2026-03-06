@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('Order List'))

@push('css_or_js')
<style>
    .custom-checkbox {
        display: inline-block;
        position: relative;
        cursor: pointer;
    }
    
    .custom-checkbox input {
        position: absolute;
        opacity: 0;
        cursor: pointer;
        width: 20px;
        height: 20px;
    }
    
    .custom-checkbox label {
        display: block;
        width: 20px;
        height: 20px;
        background: #ffffff;
        border: 2px solid #007bff;
        border-radius: 4px;
        transition: all 0.3s ease;
    }
    
    .custom-checkbox input:checked + label {
        background-color: #007bff;
        border-color: #007bff;
        position: relative;
    }
    
    .custom-checkbox input:checked + label::after {
        content: "\2713"; /* Unicode checkmark */
        font-size: 16px;
        color: white;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-weight: bold;
    }
    
    .tiptext {
        position: relative;
        display: inline-block;
        cursor: pointer;
        text-decoration: none;
    }
    
    .tiptext .description {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        background-color: #fff;
        color: #333;
        border: 1px solid #ccc;
        border-radius: 8px;
        padding: 12px 15px;
        width: max-content;
        max-width: 280px;
        box-shadow: 0px 4px 12px rgba(0, 0, 0, 0.15);
        white-space: normal;
        z-index: 9999;
        transition: opacity 0.3s ease-in-out;
    }
    
    .tiptext:hover .description {
        display: block;
    }
</style>
@endpush

@section('content')
    @php
        use Carbon\Carbon;
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $today = Carbon::today()->toDateString();
        $tomorrow = Carbon::tomorrow()->toDateString();
        $dayAfterTomorrow = Carbon::today()->addDays(2)->toDateString();
    
        // Define URLs
        $allOrdersUrl = route('admin.orders.list', ['status' => $status]);
        $todayUrl = url("admin/orders/list/$status?filter=$status&delivery_date=$today&from=$today&to=$today");
        $tomorrowUrl = url("admin/orders/list/$status?filter=$status&delivery_date=$tomorrow&from=$tomorrow&to=$tomorrow");
        $dayAfterTomorrowUrl = url("admin/orders/list/$status?filter=$status&delivery_date=$dayAfterTomorrow&from=$dayAfterTomorrow&to=$dayAfterTomorrow");
        
        $expressOrderUrl = url("admin/orders/list/$status?filter=$status&express_order=1&delivery_date=$delivery_date&from=$from&to=$to");
        $selfpickupOrderUrl = url("admin/orders/list/$status?filter=$status&self_shipping_type=self_pickup&delivery_date=$delivery_date&from=$from&to=$to");
    
        // Get current full URL
        $currentUrl = url()->full();
    @endphp
    <div class="content container-fluid">
        <!-- Page Header -->
        <div>
            <!-- Page Title -->
            <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                <h2 class="h1 mb-0">
                    <img src="{{asset('/public/assets/back-end/img/all-orders.png')}}" class="mb-1 mr-1" alt="">
                    <span class="page-header-title">
                        @if($status =='processing')
                            {{\App\CPU\translate('packaging')}}
                        @elseif($status =='failed')
                            {{\App\CPU\translate('Failed_to_Deliver')}}
                        @elseif($status == 'all')
                            {{\App\CPU\translate('all')}}
                        @else
                            {{\App\CPU\translate(str_replace('_',' ',$status))}}
                        @endif
                    </span>
                    {{\App\CPU\translate('Orders')}}
                </h2>
                <span class="badge badge-soft-dark radius-50 fz-14">{{$orders->total()}}</span>
            </div>
            <!-- End Page Title -->
            <!-- Order Tabs -->
            <ul class="nav nav-tabs" id="orderTabs">
                <li class="nav-item">
                    <a class="nav-link {{ $currentUrl == $allOrdersUrl ? 'active' : '' }}"
                       id="all-tab"
                       href="{{ $allOrdersUrl }}">
                        📦 All Orders
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $currentUrl == $todayUrl ? 'active' : '' }}"
                       id="today-tab"
                       href="{{ $todayUrl }}">
                        📅 Today
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $currentUrl == $tomorrowUrl ? 'active' : '' }}"
                       id="tomorrow-tab"
                       href="{{ $tomorrowUrl }}">
                        🔜 Tomorrow
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $currentUrl == $dayAfterTomorrowUrl ? 'active' : '' }}"
                       id="day-after-tomorrow-tab"
                       href="{{ $dayAfterTomorrowUrl }}">
                        ⏭️ Day After Tomorrow
                    </a>
                </li>
            </ul>
            </br>
            <!-- Order States -->
            <div class="card">
                <div class="card">
                    <div class="card-body">
                        <form action="{{ url()->current() }}" id="form-data" method="GET">
                            <div class="row gy-3 gx-2">
                                <div class="col-12 pb-0">
                                    <h4>{{\App\CPU\translate('select')}} {{\App\CPU\translate('date')}} {{\App\CPU\translate('range')}}</h4>
                                </div>
                                @if(request('delivery_man_id'))
                                    <input type="hidden" name="delivery_man_id" value="{{ request('delivery_man_id') }}">
                                @endif

                                <div class="col-sm-6 col-md-3">
                                    <select name="filter" class="form-control">
                                        <option value="all" {{ $filter == 'all' ? 'selected' : '' }}>{{\App\CPU\translate('all')}}</option>
                                        <option value="admin" {{ $filter == 'admin' ? 'selected' : '' }}>{{\App\CPU\translate('In_House')}}</option>
                                        <option value="seller" {{ $filter == 'seller' ? 'selected' : '' }}>{{\App\CPU\translate('Seller')}}</option>
                                        @if(($status == 'all' || $status == 'delivered') && !request()->has('delivery_man_id'))
                                        <option value="POS" {{ $filter == 'POS' ? 'selected' : '' }}>POS</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="col-sm-6 col-md-3">
                                    <div class="form-floating">
                                        <input type="date" name="from" value="{{$from}}" id="from_date"
                                            class="form-control">
                                        <label>{{\App\CPU\translate('Start_Date')}}</label>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-3 mt-2 mt-sm-0">
                                    <div class="form-floating">
                                        <input type="date" value="{{$to}}" name="to" id="to_date"
                                            class="form-control">
                                        <label>{{\App\CPU\translate('End_Date')}}</label>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-md-3 mt-2 mt-sm-0  ">
                                    <button type="submit" class="btn btn--primary btn-block" onclick="formUrlChange(this)" data-action="{{ url()->current() }}">
                                        {{\App\CPU\translate('show')}} {{\App\CPU\translate('data')}}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card-body">
                    <!-- Order stats -->
                    @if($status == 'all' && $filter != 'POS')
                    <div class="row g-2 mb-20">
                        <div class="col-sm-6 col-lg-3">
                            <!-- Card -->
                            <a class="order-stats order-stats_pending" href="{{$expressOrderUrl}}">
                                <div class="order-stats__content">
                                    <img width="20" src="{{asset('/public/assets/back-end/img/pending.png')}}" class="svg" alt="">
                                    <h6 class="order-stats__subtitle">{{\App\CPU\translate('Express Orders')}}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $express_order_count }}
                                </span>
                            </a>
                            <!-- End Card -->
                        </div>
                        
                        <div class="col-sm-6 col-lg-3">
                            <!-- Card -->
                            <a class="order-stats order-stats_pending" href="{{$selfpickupOrderUrl}}">
                                <div class="order-stats__content">
                                    <img width="20" src="{{asset('/public/assets/back-end/img/pending.png')}}" class="svg" alt="">
                                    <h6 class="order-stats__subtitle">{{\App\CPU\translate('Self Pickup Orders')}}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $shipping_delivery_type_query_count }}
                                </span>
                            </a>
                            <!-- End Card -->
                        </div>
                        @if(\App\CPU\Helpers::module_permission_check('pending'))
                        <div class="col-sm-6 col-lg-3">
                            <!-- Card -->
                            <a class="order-stats order-stats_pending" href="{{route('admin.orders.list',['pending'])}}">
                                <div class="order-stats__content">
                                    <img width="20" src="{{asset('/public/assets/back-end/img/pending.png')}}" class="svg" alt="">
                                    <h6 class="order-stats__subtitle">{{\App\CPU\translate('pending')}}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $pending_count }}
                                </span>
                            </a>
                            <!-- End Card -->
                        </div>
                        @endif

                        @if(\App\CPU\Helpers::module_permission_check('confirmed'))
                        <div class="col-sm-6 col-lg-3">
                            <!-- Card -->
                            <a class="order-stats order-stats_confirmed" href="{{route('admin.orders.list',['confirmed'])}}">
                                <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                                    <img width="20" src="{{asset('/public/assets/back-end/img/confirmed.png')}}" alt="">
                                    <h6 class="order-stats__subtitle">{{\App\CPU\translate('confirmed')}}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $confirmed_count }}
                                </span>
                            </a>
                            <!-- End Card -->
                        </div>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('processing'))
                        <div class="col-sm-6 col-lg-3">
                            <!-- Card -->
                            <a class="order-stats order-stats_packaging" href="{{route('admin.orders.list',['processing'])}}">
                                <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                                    <img width="20" src="{{asset('/public/assets/back-end/img/packaging.png')}}" alt="">
                                    <h6 class="order-stats__subtitle">{{\App\CPU\translate('Packaging')}}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $processing_count }}
                                </span>
                            </a>
                            <!-- End Card -->
                        </div>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('picking'))
                        <div class="col-sm-6 col-lg-3">
                            <!-- Card -->
                            <a class="order-stats order-stats_packaging"
                                href="{{ route('admin.orders.list', ['picking']) }}">
                                <div class="order-stats__content"
                                    style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};">
                                    <img width="20" src="{{ asset('/public/assets/back-end/img/packaging.png') }}"
                                        alt="">
                                    <h6 class="order-stats__subtitle">{{ \App\CPU\translate('picking') }}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $picking_count }}
                                </span>
                            </a>
                            <!-- End Card -->
                        </div>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('hold'))
                        <div class="col-sm-6 col-lg-3">
                            <!-- Card -->
                            <a class="order-stats order-stats_packaging"
                                href="{{ route('admin.orders.list', ['hold']) }}">
                                <div class="order-stats__content"
                                    style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};">
                                    <img width="20" src="{{ asset('/public/assets/back-end/img/packaging.png') }}"
                                        alt="">
                                    <h6 class="order-stats__subtitle">{{ \App\CPU\translate('hold') }}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $hold_count }}
                                </span>
                            </a>
                            <!-- End Card -->
                        </div>
                        @endif
                       
                        @if(\App\CPU\Helpers::module_permission_check('picking_completed'))
                        <div class="col-sm-6 col-lg-3">
                            <!-- Card -->
                            <a class="order-stats order-stats_packaging"
                                href="{{ route('admin.orders.list', ['partially_picked']) }}">
                                <div class="order-stats__content"
                                    style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};">
                                    <img width="20" src="{{ asset('/public/assets/back-end/img/packaging.png') }}"
                                        alt="">
                                    <h6 class="order-stats__subtitle">{{ \App\CPU\translate('partially_picked') }}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $partially_picked_count }}
                                </span>
                            </a>
                            <!-- End Card -->
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <!-- Card -->
                            <a class="order-stats order-stats_packaging"
                                href="{{ route('admin.orders.list', ['pickingcompleted']) }}">
                                <div class="order-stats__content"
                                    style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};">
                                    <img width="20" src="{{ asset('/public/assets/back-end/img/packaging.png') }}"
                                        alt="">
                                    <h6 class="order-stats__subtitle">{{ \App\CPU\translate('picking Completed') }}
                                    </h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $pickingcompleted_count }}
                                </span>
                            </a>
                            <!-- End Card -->
                        </div>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('out_for_delivery'))
                        <div class="col-sm-6 col-lg-3">
                            <!-- Card -->
                            <a class="order-stats order-stats_out-for-delivery" href="{{route('admin.orders.list',['out_for_delivery'])}}">
                                <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                                    <img width="20" src="{{asset('/public/assets/back-end/img/out-of-delivery.png')}}" alt="">
                                    <h6 class="order-stats__subtitle">{{\App\CPU\translate('out_for_delivery')}}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $out_for_delivery_count }}
                                </span>
                            </a>
                            <!-- End Card -->
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <!-- Card -->
                            <a class="order-stats order-stats_out-for-delivery" href="{{route('admin.orders.list',['delivery_started'])}}">
                                <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                                    <img width="20" src="{{asset('/public/assets/back-end/img/out-of-delivery.png')}}" alt="">
                                    <h6 class="order-stats__subtitle">{{\App\CPU\translate('delivery_started')}}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $delivery_started_count }}
                                </span>
                            </a>
                            <!-- End Card -->
                        </div>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('delivered'))
                        <div class="col-sm-6 col-lg-3">
                            <div class="order-stats order-stats_delivered cursor-pointer"
                                onclick="location.href='{{route('admin.orders.list',['delivered'])}}'">
                                <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                                    <img width="20" src="{{asset('/public/assets/back-end/img/delivered.png')}}" alt="">
                                    <h6 class="order-stats__subtitle">{{\App\CPU\translate('delivered')}}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $delivered_count }}
                                </span>
                            </div>
                        </div>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('cancelled'))
                        <div class="col-sm-6 col-lg-3">
                            <div class="order-stats order-stats_canceled cursor-pointer"
                                onclick="location.href='{{route('admin.orders.list',['canceled'])}}'">
                                <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                                    <img width="20" src="{{asset('/public/assets/back-end/img/canceled.png')}}" alt="">
                                    <h6 class="order-stats__subtitle">{{\App\CPU\translate('canceled')}}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $canceled_count }}
                                </span>
                            </div>
                        </div>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('returned'))
                        <div class="col-sm-6 col-lg-3">
                            <div class="order-stats order-stats_returned cursor-pointer"
                                onclick="location.href='{{route('admin.orders.list',['returned'])}}'">
                                <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                                    <img width="20" src="{{asset('/public/assets/back-end/img/returned.png')}}" alt="">
                                    <h6 class="order-stats__subtitle">{{\App\CPU\translate('returned')}}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $returned_count }}
                                </span>
                            </div>
                        </div>
                        @endif
                        
                        @if(\App\CPU\Helpers::module_permission_check('failed_to_delivery'))
                        <div class="col-sm-6 col-lg-3">
                            <div class="order-stats order-stats_failed cursor-pointer"
                                onclick="location.href='{{route('admin.orders.list',['failed'])}}'">
                                <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
                                    <img width="20" src="{{asset('/public/assets/back-end/img/failed-to-deliver.png')}}" alt="">
                                    <h6 class="order-stats__subtitle">{{\App\CPU\translate('Failed_To_Delivery')}}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $failed_count }}
                                </span>
                            </div>
                        </div>
                        @endif
                    </div>
                    @endif
                    <!-- End Order stats -->
                    @if($status == 'all' && $filter != 'POS')
                    <div class="row g-2 mb-20">
                        @foreach($cityOrders as $cityOrder)
                        <div class="col-sm-6 col-lg-3">
                            <!-- Card -->
                            <a class="order-stats order-stats_pending" href="{{ request()->fullUrlWithQuery(['city' => $cityOrder->city]) }}">
                                <div class="order-stats__content">
                                    <svg
                                        width="20"
                                        height="50"
                                        viewBox="0 0 64 64"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                    >
                                        <rect width="64" height="64" fill="#87CEEB"/> <!-- Sky background -->
                                        
                                        <!-- Buildings -->
                                        <rect x="5" y="30" width="10" height="30" fill="#FF5733"/>  <!-- Orange Building -->
                                        <rect x="18" y="20" width="12" height="40" fill="#33A8FF"/> <!-- Blue Building -->
                                        <rect x="34" y="25" width="10" height="35" fill="#4CAF50"/> <!-- Green Building -->
                                        <rect x="48" y="15" width="12" height="45" fill="#FFD700"/> <!-- Yellow Building -->
                                        
                                        <!-- Windows -->
                                        <rect x="8" y="35" width="2" height="2" fill="white"/>
                                        <rect x="8" y="40" width="2" height="2" fill="white"/>
                                        <rect x="8" y="45" width="2" height="2" fill="white"/>
                                    
                                        <rect x="21" y="25" width="2" height="2" fill="white"/>
                                        <rect x="21" y="30" width="2" height="2" fill="white"/>
                                        <rect x="21" y="35" width="2" height="2" fill="white"/>
                                    
                                        <rect x="37" y="30" width="2" height="2" fill="white"/>
                                        <rect x="37" y="35" width="2" height="2" fill="white"/>
                                        <rect x="37" y="40" width="2" height="2" fill="white"/>
                                    
                                        <rect x="51" y="20" width="2" height="2" fill="white"/>
                                        <rect x="51" y="25" width="2" height="2" fill="white"/>
                                        <rect x="51" y="30" width="2" height="2" fill="white"/>
                                    
                                        <!-- Ground -->
                                        <rect y="58" width="64" height="6" fill="black"/>
                                    </svg>


                                    <h6 class="order-stats__subtitle">{{\App\CPU\translate($cityOrder->city)}}</h6>
                                </div>
                                <span class="order-stats__title">
                                    {{ $cityOrder->delivered_count }} / {{ $cityOrder->total_orders }}
                                </span>
                            </a>
                            <!-- End Card -->
                        </div>
                        @endforeach
                    </div>
                    @endif
                    <!-- Data Table Top -->
                    <div class="px-3 py-4 light-bg">
                        <div class="row g-2 flex-grow-1">
                            <div class="col-sm-8 col-md-6 col-lg-4">
                                <form action="" method="GET">
                                    <!-- Search -->
                                    <div class="input-group input-group-custom input-group-merge">
                                        <div class="input-group-prepend">
                                            <div class="input-group-text">
                                                <i class="tio-search"></i>
                                            </div>
                                        </div>
                                        <input id="datatableSearch_" type="search" name="search" class="form-control"
                                            placeholder="{{\App\CPU\translate('Search by Order ID')}}" aria-label="Search by Order ID" value="{{ $search }}"
                                            required>
                                        <button type="submit" class="btn btn--primary input-group-text">{{\App\CPU\translate('search')}}</button>
                                    </div>
                                    <!-- End Search -->
                                </form>
                            </div>
                            <div class="col-sm-4 col-md-6 col-lg-8 d-flex justify-content-sm-end">
                                <a class="btn btn--primary px-4" target="_blank" href="#" id="generate_pick_list_invoice">
                                    <i class="tio-print mr-1"></i> {{ \App\CPU\translate('generate') }} {{ \App\CPU\translate('pick_list') }}
                                </a> &emsp;
                                <button type="button" class="btn btn-outline--primary" data-toggle="dropdown">
                                    <i class="tio-download-to"></i>
                                    {{\App\CPU\translate('export')}}
                                    <i class="tio-chevron-down"></i>
                                </button>

                                <ul class="dropdown-menu dropdown-menu-right">
                                    <li>
                                        <a type="submit" class="dropdown-item d-flex align-items-center gap-2" href="{{ route('admin.orders.order-bulk-export', ['delivery_man_id' => request('delivery_man_id'), 'status' => $status, 'from' => $from, 'to' => $to, 'filter' => $filter, 'search' => $search, 'delivery_date' => $delivery_date, 'city' => $city]) }}">
                                            <img width="14" src="{{asset('/public/assets/back-end/img/excel.png')}}" alt="">
                                            {{\App\CPU\translate('Excel')}}
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <!-- End Row -->
                    </div>
                    <!-- End Data Table Top -->
                    @if($country_code == 'IN')
                    <div class="px-3 py-4 light-bg">
                        <form id="submit-assign-route"
                              name="customerrouteForm"
                              onsubmit="return customer_validateForm()"
                              style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }};">
                            @csrf
                            <div class="row g-3 align-items-end">
                                <div class="col-sm-6 col-md-4 col-lg-4">
                                    <label for="route_type" class="form-label">{{ \App\CPU\translate('Select Route') }}</label>
                                    <select name="route_type" id="route_type" class="form-control">
                                        <option value="" disabled selected>{{ \App\CPU\translate('Select Route') }}</option>
                                        @foreach($dairy_routes as $r)
                                            <option value="{{ $r->id }}" {{ $r->id == $route_id ? 'selected' : '' }}>
                                                {{ $r->route }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-sm-6 col-md-3 col-lg-3">
                                    <label for="picker_man_id" class="form-label">{{ \App\CPU\translate('Select PickerMan') }}</label>
                                    <select name="picker_man_id" id="picker_man_id" class="form-control"  >
                                        <option value="" disabled selected>{{ \App\CPU\translate('Select PickerMan') }}</option>
                                        @foreach($picker_men as $r)
                                            <option value="{{ $r->id }}">
                                                {{ $r->f_name }} {{ $r->l_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-sm-6 col-md-3 col-lg-3">
                                    <label for="delivery_man_id" class="form-label">{{ \App\CPU\translate('Select DeliveryMan') }}</label>
                                    <select name="delivery_man_id" id="delivery_man_id" class="form-control"  >
                                        <option value="" disabled selected>{{ \App\CPU\translate('Select DeliveryMan') }}</option>
                                        @foreach($deliver_men as $r)
                                            <option value="{{ $r->id }}">
                                                {{ $r->f_name }} {{ $r->l_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-sm-6 col-md-2 col-lg-2">
                                    <button type="submit" class="btn btn--primary w-100">
                                        <i class="tio-add"></i> {{ \App\CPU\translate('Assign') }}
                                    </button>
                                </div>
                            </div>

                        </form>

                    </div>
                    @endif
                    <!-- Table -->
                    <div class="table-responsive datatable-custom">
                        <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                            style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}}">
                            <thead class="thead-light thead-50 text-capitalize">
                                <tr>
                                    <th class="text-center">
                                        <div class="custom-checkbox">
                                            <input type="checkbox" id="select-all">
                                            <label for="select-all"></label>
                                        </div>
                                    </th>
                                    <th class="">{{\App\CPU\translate('SL')}}</th>
                                    <th class="text-center">{{\App\CPU\translate('Action')}}</th>
                                    <th>{{\App\CPU\translate('Route')}} {{\App\CPU\translate('Name')}}</th>
                                     <th class="">{{\App\CPU\translate('Branch Name')}}</th>
                                    <th>{{\App\CPU\translate('Order')}} {{\App\CPU\translate('ID')}}</th>
                                    <th>{{\App\CPU\translate('Order')}} {{\App\CPU\translate('Date')}}</th>
                                    <th>{{\App\CPU\translate('delivery')}} {{\App\CPU\translate('date')}}</th>
                                    @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                                        <th>{{\App\CPU\translate('Membership')}} {{\App\CPU\translate('ID')}}</th>
                                        <th>{{\App\CPU\translate('Village')}}</th>
                                        <th>{{\App\CPU\translate('Gramasathi')}}</th>
                                    @endif
                                    <th>{{\App\CPU\translate('customer')}} {{\App\CPU\translate('info')}}</th>
                                    <th>{{\App\CPU\translate('Order Type')}}</th>
                                    <th>{{ \App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1 
                                        ? \App\CPU\translate('City') 
                                        : \App\CPU\translate('Emirate') 
                                    }}</th>
                                    @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 0)
                                        <th>{{\App\CPU\translate('Zone')}}</th>
                                    @endif
                                    <th class="text-right">{{\App\CPU\translate('Total')}} {{\App\CPU\translate('Amount')}}</th>
                                    @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                                        <th>{{ \App\CPU\translate('Credit Limit') }}</th>
                                    @endif
                                    @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                                        <th>{{ \App\CPU\translate('Credit Balance') }}</th>
                                    @endif
                                    <th class="text-right">{{ 'Balance'}} {{\App\CPU\translate('Amount')}}</th>
                                    <th class="text-center">{{\App\CPU\translate('Order')}} {{\App\CPU\translate('Status')}} </th>
                                    <th class="text-center">{{\App\CPU\translate('delivery_man')}} {{\App\CPU\translate('info')}} </th>
                                    <th class="text-center">{{\App\CPU\translate('picker')}} {{\App\CPU\translate('info')}} </th>
                                    <th class="text-center">{{\App\CPU\translate('Cancelled')}} {{\App\CPU\translate('By')}} </th>
                                    <th>{{\App\CPU\translate('Order')}} {{\App\CPU\translate('From')}}</th>
                                    <th>{{\App\CPU\translate('order')}} {{\App\CPU\translate('transfer')}} {{\App\CPU\translate('reason')}}</th>
                                    <th>{{\App\CPU\translate('Store')}}</th>
                                    
                                </tr>
                            </thead>
                            

                            <tbody>
                            @foreach($orders as $key=>$order)
                               <?php
                                    $amount = 0;
                                
                                    if ($order->payment_method === 'cash_on_delivery' && $order->payment_status === 'unpaid') {
                                        $amount = $order->wallet_amount_paid > 0
                                            ? ($order->order_amount - $order->wallet_amount_paid)
                                            : $order->order_amount;
                                    }

                               ?>
                                <tr class="status-{{$order['order_status']}} class-all">
                                    <td class="text-center">
                                        <div class="custom-checkbox">
                                            <input type="checkbox" class="select-item" name="selected_orders[]" value="{{$order['id']}}" id="checkbox-{{$order['id']}}">
                                            <label for="checkbox-{{$order['id']}}"></label>
                                        </div>
                                    </td>
                                    <td class="">
                                        {{$orders->firstItem()+$key}}
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-center gap-2">
                                            <a class="btn btn-outline--primary square-btn btn-sm mr-1" title="{{\App\CPU\translate('view')}}"
                                                href="{{route('admin.orders.details',['id'=>$order['id']])}}">
                                                <img src="{{asset('/public/assets/back-end/img/eye.svg')}}" class="svg" alt="">
                                            </a>
                                            <a class="btn btn-outline-success square-btn btn-sm mr-1" target="_blank" title="{{\App\CPU\translate('invoice')}}"
                                                href="{{route('admin.orders.generate-invoice',[$order['id']])}}">
                                                <i class="tio-download-to"></i>
                                            </a>
                                        </div>
                                    </td>
                                    <td>{{ $order->route?->route ?? '' }}</td>
                                    <td>
                                        @if(isset($order['branch']) && $order['branch']->name)
                                            <span class="badge bg-success text-white">
                                                {{ str_replace('_', ' ', $order['branch']->name) }}
                                            </span>
                                        @else
                                            <span class="badge bg-danger text-white">No Branch</span>
                                        @endif
                                    </td>
                                    <td >
                                        <a class="title-color" href="{{route('admin.orders.details',['id'=>$order['id']])}}">{{$order['id']}}</a>
                                    </td>
                                    <td>
                                        <div>{{date('d M Y',strtotime($order['created_at']))}},</div>
                                        <div>{{ date("h:i A",strtotime($order['created_at'])) }}</div>
                                    </td>
                                    <td>
                                        @if ($order->delivery_date)
                                        <div>{{date('d M Y',strtotime($order['delivery_date']))}},</div>
                                        @endif
                                        @if(isset($order['time_slot_id']))
                                        @php($timeslot = App\Model\TimeSlot::find($order['time_slot_id']))
                                            @if($timeslot)
                                             <span class="text-success font-weight-bold">
                                                {{ date('h:i A', strtotime($timeslot->start_time)) }} - {{ date('h:i A', strtotime($timeslot->end_time)) }}
                                            </span>
                                            @endif
                                        @endif
                                    </td>
                                    
                                    @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                                        <td>{{$order->customer['prompt_membership_id'] ?? ''}}</td>
                                        <?php
                                        $villageName = '';
                                        $gramsathiName = '';
                                            if ($order && $order->customer_id) {
                                    
                                                $customer = \App\User::select('village_id')
                                                    ->where('id', $order->customer_id)
                                                    ->first();
                                    
                                                if ($customer && $customer->village_id) {
                                    
                                                    $village = \App\Model\Village::select('name')
                                                        ->where('id', $customer->village_id)
                                                        ->first();
                                    
                                                    $villageName = $village->name ?? '';
                                    
                                                    $gramsathi = \App\Model\Admin::select('name')
                                                        ->where('village_id', $customer->village_id)
                                                        ->first();
                                    
                                                    $gramsathiName = $gramsathi->name ?? '';
                                                }
                                            }
                                        ?>

                                        <td>{{ $villageName ?: '-' }}</td>
                                        <td>{{ $gramsathiName ?: '-' }}</td>
                                    @endif

                                    <td>
                                        @if($order->customer_id == 0)
                                            <strong class="title-name">{{\App\CPU\translate('walking_customer')}}</strong>
                                        @else
                                            @if($order->customer)
                                                <a class="text-body text-capitalize tiptext" href="#">
                                                    <strong class="title-name">{{$order->customer['f_name'].' '.$order->customer['l_name']}}</strong>
                                                    <div class="description"> 
                                                        <span class="text-left d-flex flex-column pl-0 mt-2 mt-sm-0">
                                                           
                                                           <span>
                                                               @if($order->shippingAddress)
                                                                @php($shipping=$order->shippingAddress)
                                                            @else
                                                                @php($shipping=json_decode($order['shipping_address_data']))
                                                            @endif
                                                            @if($shipping)
                                                                <?php
                                                                
                                                                $address = isset($shipping->address) ? $shipping->address : '';
                                                                $city = isset($shipping->city) ? $shipping->city : '';
                                                                $zip = isset($shipping->zip) ? $shipping->zip : '';
                                                            
                                                                // Break words after 15 characters
                                                                $address = wordwrap($address, 15, "<br>", true);
                                                                $city = wordwrap($city, 15, "<br>", true);
                                                                $zip = wordwrap($zip, 15, "<br>", true);
                                                                ?>
                                                               
                                                                {!! $address ? $address . ',<br>' : '' !!}
                                                                {!! $city ? $city . ',<br>' : '' !!}
                                                                {!! $zip !!}
                                                                
                                                            @endif
                                                           </span>
                                                           

                                                       
                                                        </span>
                                                    </div>
                                                </a>
                                                
                                                <a class="d-block title-color tiptext" href="tel:{{ $order->customer['phone'] }}">{{ $order->customer['phone'] }}
                                                <div class="description"> 
                                                        <span class="text-left d-flex flex-column pl-0 mt-2 mt-sm-0">
                                                           
                                                           <span>
                                                               @if($order->shippingAddress)
                                                                @php($shipping=$order->shippingAddress)
                                                            @else
                                                                @php($shipping=json_decode($order['shipping_address_data']))
                                                            @endif
                                                            @if($shipping)
                                                                <?php
                                                                
                                                                $address = isset($shipping->address) ? $shipping->address : '';
                                                                $city = isset($shipping->city) ? $shipping->city : '';
                                                                $zip = isset($shipping->zip) ? $shipping->zip : '';
                                                            
                                                                // Break words after 15 characters
                                                                $address = wordwrap($address, 15, "<br>", true);
                                                                $city = wordwrap($city, 15, "<br>", true);
                                                                $zip = wordwrap($zip, 15, "<br>", true);
                                                                ?>
                                                                
                                                                
                                                                {!! $address ? $address . ',<br>' : '' !!}
                                                                {!! $city ? $city . ',<br>' : '' !!}
                                                                {!! $zip !!}
                                                            @endif
                                                           </span>
                                                           

                                                       
                                                        </span>
                                                    </div>
                                                </a>
                                                
                                            @else
                                                <label class="badge badge-danger fz-12">{{\App\CPU\translate('invalid_customer_data')}}</label>
                                            @endif
                                        @endif
                                    </td>
                                    <!--<td>-->
                                    <!--   {{$order['shipping_delivery_type']=='self_pickup' ? \App\CPU\translate('Self Pickup') : \App\CPU\translate('Delivery')}}-->
                                    <!--</td>-->
                                    <td>
                                        {{ \App\CPU\translate($order['express_order'] == 1 ? 'Express Delivery' : (\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1 && $order->shipping_delivery_type == 'delivery' 
                                            ? 'Home Delivery' 
                                            : $order->shipping_delivery_type)) }}
                                    </td>
                                    @php($shipping = $order->shippingAddress ?? json_decode($order['shipping_address_data'], true))
                                    <td>{{ $shipping['city'] ?? '' }}</td>
                                    @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 0)<td>{{ $shipping['area'] ?? '' }}</td>@endif
                                    
                                    <td class="text-right">
                                        <div>
                                            @php($discount = 0)
                                            @if($order->coupon_discount_bearer == 'inhouse' && !in_array($order['coupon_code'], [0, NULL]))
                                                @php($discount = $order->discount_amount)
                                            @endif
                                            {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($order->order_amount))}}
                                        </div>

                                        @if($order->payment_status=='paid')
                                            <span class="badge text-success fz-12 px-0">
                                                {{\App\CPU\translate('paid')}}
                                            </span>
                                        @else
                                            <span class="badge text-danger fz-12 px-0">
                                                {{\App\CPU\translate('unpaid')}}
                                            </span>
                                        @endif
                                    </td>
                                    @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                                        <td>
                                            {{ \App\CPU\BackEndHelper::set_symbol(
                                                \App\CPU\BackEndHelper::usd_to_currency(
                                                    $order->credit_limit ?? 0
                                                )
                                            ) }}
                                        </td>
                                    @endif
                                    
                                    @if(\App\CPU\Helpers::get_business_settings('prompt_membership_flag') == 1)
                                        <td>
                                            {{ \App\CPU\BackEndHelper::set_symbol(
                                                \App\CPU\BackEndHelper::usd_to_currency(
                                                    $order->available_credit ?? 0
                                                )
                                            ) }}
                                        </td>
                                    @endif
                                    <td> 
                                    {{ \App\CPU\BackEndHelper::set_symbol( \App\CPU\BackEndHelper::usd_to_currency($amount)) }}
                                    </td>
                                    <td class="text-center text-capitalize">
                                        @if($order['order_status']=='pending')
                                            <span class="badge badge-soft-info fz-12">
                                                {{\App\CPU\translate($order['order_status'])}}
                                            </span>

                                        @elseif($order['order_status']=='processing' || $order['order_status']=='out_for_delivery')
                                            <span class="badge badge-soft-warning fz-12">
                                                {{str_replace('_',' ',$order['order_status'] == 'processing' ? \App\CPU\translate('packaging'):\App\CPU\translate($order['order_status']))}}
                                            </span>
                                        @elseif($order['order_status']=='confirmed')
                                            <span class="badge badge-soft-success fz-12">
                                                {{\App\CPU\translate($order['order_status'])}}
                                            </span>
                                        @elseif($order['order_status']=='failed')
                                            <span class="badge badge-danger fz-12">
                                                {{\App\CPU\translate('failed_to_deliver')}}
                                            </span>
                                        @elseif($order['order_status']=='delivered')
                                            <span class="badge badge-soft-success fz-12">
                                                {{\App\CPU\translate($order['order_status'])}}
                                            </span>
                                        @else
                                            <span class="badge badge-soft-danger fz-12">
                                                {{\App\CPU\translate($order['order_status'])}}
                                            </span>
                                        @endif
                                    </td>
                                     
                                    <td class="font-weight-medium">
                                        @if($order->delivery_man)
                                            {{ $order->delivery_man->f_name }} {{ $order->delivery_man->l_name }}<br>
                                            {{ $order->delivery_man->phone }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    
                                    <td class="font-weight-medium">
                                        @if($order->picker_man)
                                            {{ $order->picker_man->f_name }} {{ $order->picker_man->l_name }}<br>
                                            {{ $order->picker_man->phone }}
                                        @else
                                            -
                                        @endif
                                    </td>

                                    <td>
                                        @if(!empty($order->cancelled_by))
                                            @php($cancelledBy = json_decode($order->cancelled_by, true))
                                            @if(is_array($cancelledBy))
                                                <div>{{ $cancelledBy['role'] ?? '' }} ({{ $cancelledBy['name'] ?? '' }})</div>
                                                @if(!empty($cancelledBy['email']))
                                                    <div class="text-success font-weight-bold">{{ $cancelledBy['email'] }}</div>
                                                @endif
                                            @else
                                                -
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="text-center font-weight-medium" >
                                        {{strtoupper($order['order_generation_on'])}}
                                    </td>
                                    <td class="text-center font-weight-medium">
                                        @if($order->latestTransfer)
                                            <div class="text-left">
                                                <small class="d-block">
                                                    <strong>From:</strong>
                                                    {{ $order->latestTransfer->fromBranch->name ?? '-' }}
                                                </small>
                                        
                                                <small class="d-block">
                                                    <strong>To:</strong>
                                                    {{ $order->latestTransfer->toBranch->name ?? '-' }}
                                                </small>
                                        
                                                <small class="d-block text-muted">
                                                    <strong>Reason:</strong>
                                                    {{ 
                                                        $order->latestTransfer->reason_value
                                                        ?? $order->latestTransfer->reason->reason
                                                        ?? '—'
                                                    }}
                                                </small>
                                            </div>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif

                                    </td>
                                    <td>
                                        <span class="store-name font-weight-medium">
                                            @if($order->seller_is == 'seller')
                                                {{ isset($order->seller->shop) ? $order->seller->shop->name : 'Store not found' }}
                                            @elseif($order->seller_is == 'admin')
                                                {{\App\CPU\translate('In-House')}}
                                            @endif
                                        </span>
                                    </td>
                                    
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <!-- End Table -->

                    <!-- Pagination -->
                    <div class="table-responsive mt-4">
                        <div class="d-flex justify-content-lg-end">
                            <!-- Pagination -->
                            {!! $orders->appends(request()->query())->links() !!}
                        </div>
                    </div>
                    <!-- End Pagination -->
                </div>
                
            </div>
            <!-- End Order States -->
            
            <!-- Nav Scroller -->
            <div class="js-nav-scroller hs-nav-scroller-horizontal d-none">
                <span class="hs-nav-scroller-arrow-prev d-none">
                    <a class="hs-nav-scroller-arrow-link" href="javascript:;">
                        <i class="tio-chevron-left"></i>
                    </a>
                </span>

                <span class="hs-nav-scroller-arrow-next d-none">
                    <a class="hs-nav-scroller-arrow-link" href="javascript:;">
                        <i class="tio-chevron-right"></i>
                    </a>
                </span>

                <!-- Nav -->
                <ul class="nav nav-tabs page-header-tabs">
                    <li class="nav-item">
                        <a class="nav-link active" href="#">{{\App\CPU\translate('order_list')}}</a>
                    </li>
                </ul>
                <!-- End Nav -->
            </div>
            <!-- End Nav Scroller -->
        </div>
        <!-- End Page Header -->
    </div>
@endsection

@push('script_2')
    <script>
        function filter_order() {
            $.get({
                url: '{{route('admin.orders.inhouse-order-filter')}}',
                contentType: false,
                processData: false,
                beforeSend: function () {
                    $('#loading').show();
                },
                success: function (data) {
                    toastr.success('{{\App\CPU\translate('order_filter_success')}}');
                    location.reload();
                },
                complete: function () {
                    $('#loading').hide();
                },
            });
        };
    </script>
    <script>
        $('#from_date,#to_date').change(function () {
            let fr = $('#from_date').val();
            let to = $('#to_date').val();
            if(fr != ''){
                $('#to_date').attr('required','required');
            }
            if(to != ''){
                $('#from_date').attr('required','required');
            }
            if (fr != '' && to != '') {
                if (fr > to) {
                    $('#from_date').val('');
                    $('#to_date').val('');
                    toastr.error('{{\App\CPU\translate('Invalid date range')}}!', Error, {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            }

        })
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            debugger;
            const selectAllCheckbox = document.getElementById("select-all");
            const checkboxes = document.querySelectorAll(".select-item");
    
            selectAllCheckbox.addEventListener("change", function() {
                debugger;
                checkboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
            });
    
            checkboxes.forEach(checkbox => {
                checkbox.addEventListener("change", function() {
                    debugger;
                    if (!this.checked) {
                        selectAllCheckbox.checked = false;
                    } else if (document.querySelectorAll(".select-item:checked").length === checkboxes.length) {
                        selectAllCheckbox.checked = true;
                    }
                });
            });
        });
    </script>
    <script>
        document.getElementById("generate_pick_list_invoice").addEventListener("click", function (event) {
            event.preventDefault();
    
            let selectedOrders = [];
            document.querySelectorAll(".select-item:checked").forEach(checkbox => {
                selectedOrders.push(checkbox.value);
            });
    
            if (selectedOrders.length === 0) {
                alert("Please select at least one order.");
                return;
            }
    
            // Convert selected orders to a URL parameter
            let queryString = encodeURIComponent(selectedOrders.join(','));
            var url = "{{ route('admin.orders.generate-pick-list-invoice') }}?order_ids=" + queryString;
            window.location.href = url;
        });
    </script>
    <script>

        var fields = $("input[name='selected_orders[]']").serializeArray();
        var route_type = document.getElementById('route_type').value;
        var delivery_man_id = document.getElementById('delivery_man_id').value;
        var picker_man_id = document.getElementById('picker_man_id').value;

        $('#submit-assign-route').on('submit', function (e) {
            debugger;
            e.preventDefault();
            const fields = $("input[name='selected_orders[]']").serializeArray();
            const route_type = $('#route_type').val();
            const picker_man_id = $('#picker_man_id').val();
            const delivery_man_id = $('#delivery_man_id').val();

            if (fields.length === 0) {
                toastr.warning('{{ \App\CPU\translate("select_minimum_one_selection_box") }}', {
                    CloseButton: true,
                    ProgressBar: true
                });
                return false;
            }

        

            const postData = {
                _token: '{{ csrf_token() }}',
                key: fields,
                route_type,
                picker_man_id,
                delivery_man_id,

            };

        

            let targetRoute = '';
            if (picker_man_id !== 'null' && picker_man_id !== "" && picker_man_id !== null) {
                targetRoute = '{{ route("admin.orders.selected-orders") }}';
            } else if (delivery_man_id !== 'null' && delivery_man_id !== "" && delivery_man_id !== null) {
                targetRoute = '{{ route("admin.orders.selected-orders-delivery") }}';
            } else {
                toastr.warning('Please select either a Picker Man or a Delivery Man.', {
                    CloseButton: true,
                    ProgressBar: true
                });
                return false;
            }

        

            $.post(targetRoute, postData, function (response) {
                if (response.status === 1) {
                    location.reload();
                } else {
                    toastr.error('Assignment failed.');
                }

            }).fail(function () {
                toastr.error('Server error.');
            });

        });



    </script>

    <script>

        function customer_validateForm(){
            debugger;
            let route_type = document.forms["customerrouteForm"]["route_type"].value;
            let delivery_man_id = document.forms["customerrouteForm"]["delivery_man_id"].value;
            let picker_man_id = document.forms["customerrouteForm"]["picker_man_id"].value;
            
    
            if((delivery_man_id==''||delivery_man_id==null||delivery_man_id=="null")&&(picker_man_id==''||picker_man_id==null||picker_man_id=="null")){
                Swal.fire({
                    type: 'error',
                    title: 'Delivery Or Picker',
                    text: 'Please Choose the any one DeliveryMan or PickerMan'
                });
                return false;
            }
    
        }
    
        
    
        $('#route_type').on('change', function () {
            var selectedValue = $(this).val();
            var currentQuery = @json(request()->query());
            var baseUrl = @json(url()->current());
            // Update or add the route_type in the query
            currentQuery.route_type = selectedValue;
            // Build query string
            var queryString = new URLSearchParams(currentQuery).toString();
            // Check if the query string is empty
            if (queryString == '') {
                window.location.href = baseUrl + '?route_type=' + encodeURIComponent(selectedValue);
            } else {
                window.location.href = baseUrl + '?' + queryString;
            }
    
        });

    </script>

@endpush
