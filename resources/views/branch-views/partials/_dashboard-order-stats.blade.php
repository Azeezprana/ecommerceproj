<div class="col-sm-6 col-lg-3">
    <!-- Business Analytics Card -->
    <div class="business-analytics">
        <h5 class="business-analytics__subtitle">{{\App\CPU\translate('total_units_sold')}}</h5>
        <h2 class="business-analytics__title">{{ $data['total_sale'] }}</h2>
        <img src="{{asset('/public/assets/back-end/img/total-sale.png')}}" class="business-analytics__img" alt="">
    </div>
    <!-- End Business Analytics Card -->
</div>
<div class="col-sm-6 col-lg-3">
    <!-- Business Analytics Card -->
    <div class="business-analytics">
        <h5 class="business-analytics__subtitle">{{\App\CPU\translate('Total Stores')}}</h5>
        <h2 class="business-analytics__title">{{ $data['store'] }}</h2>
        <img src="{{asset('/public/assets/back-end/img/total-stores.png')}}" class="business-analytics__img" alt="">
    </div>
    <!-- End Business Analytics Card -->
</div>
<div class="col-sm-6 col-lg-3">
    <!-- Business Analytics Card -->
    <div class="business-analytics">
        <h5 class="business-analytics__subtitle">{{\App\CPU\translate('Total Products')}}</h5>
        <h2 class="business-analytics__title">{{ $data['product'] }}</h2>
        <p style="margin: 0;">
            <span style="color: green;">
                {{ \App\CPU\translate('Active') }}: {{ $data['active-products'] }}
            </span>
            &nbsp;&nbsp;
            <span style="color: red;">
                {{ \App\CPU\translate('Inactive') }}: {{ $data['inactive-products'] }}
            </span>
        </p>
        <img src="{{asset('/public/assets/back-end/img/total-product.png')}}" class="business-analytics__img" alt="">
    </div>
    <!-- End Business Analytics Card -->
</div>
<div class="col-sm-6 col-lg-3">
    <!-- Business Analytics Card -->
    <div class="business-analytics">
        <h5 class="business-analytics__subtitle">{{\App\CPU\translate('Total Customers')}}</h5>
        <h2 class="business-analytics__title">{{ $data['customer'] }}</h2>
        <img src="{{asset('/public/assets/back-end/img/total-customer.png')}}" class="business-analytics__img" alt="">
    </div>
    <!-- End Business Analytics Card -->
</div>
@if(\App\CPU\Helpers::module_permission_check_branch('express_orders'))
<div class="col-sm-6 col-lg-3">
    <!-- Card -->
    <a class="order-stats order-stats_pending" href="{{ route('branch.orders.list', [ 'all', 'express_order' => 1]) }}">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/packaging.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('express_orders')}}</h6>
        </div>
        <span class="order-stats__title">
            {{$data['express_order']}}
        </span>
    </a>
    <!-- End Card -->
</div>
@endif
@if(\App\CPU\Helpers::module_permission_check_branch('express_orders'))
<div class="col-sm-6 col-lg-3">
    <!-- Card -->
    <a class="order-stats order-stats_pending" href="{{ route('branch.orders.list', [ 'all', 'self_shipping_type' => 'self_pickup']) }}">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/packaging.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('self_pickup')}}</h6>
        </div>
        <span class="order-stats__title">
            {{$data['self_shipping_type_order']}}
        </span>
    </a>
    <!-- End Card -->
</div>
@endif
@if(\App\CPU\Helpers::module_permission_check_branch('pending'))
<div class="col-sm-6 col-lg-3">
    <!-- Card -->
    <a class="order-stats order-stats_pending" href="{{route('branch.orders.list',['pending'])}}">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/pending.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('pending')}}</h6>
        </div>
        <span class="order-stats__title">
            {{$data['pending']}}
        </span>
    </a>
    <!-- End Card -->
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('confirmed'))
<div class="col-sm-6 col-lg-3">
    <!-- Card -->
    <a class="order-stats order-stats_confirmed" href="{{route('branch.orders.list',['confirmed'])}}">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/confirmed.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('confirmed')}}</h6>
        </div>
        <span class="order-stats__title">
            {{$data['confirmed']}}
        </span>
    </a>
    <!-- End Card -->
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('processing'))
<div class="col-sm-6 col-lg-3">
    <!-- Card -->
    <a class="order-stats order-stats_packaging" href="{{route('branch.orders.list',['processing'])}}">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/packaging.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('Packaging')}}</h6>
        </div>
        <span class="order-stats__title">
            {{$data['processing']}}
        </span>
    </a>
    <!-- End Card -->
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('picking'))
<div class="col-sm-6 col-lg-3">
    <!-- Card -->
    <a class="order-stats order-stats_packaging" href="{{route('branch.orders.list',['picking'])}}">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/packaging.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('picking')}}</h6>
        </div>
        <span class="order-stats__title">
            {{$data['picking']}}
        </span>
    </a>
    <!-- End Card -->
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('hold'))
<div class="col-sm-6 col-lg-3">
    <!-- Card -->
    <a class="order-stats order-stats_packaging" href="{{route('branch.orders.list',['hold'])}}">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/packaging.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('hold')}}</h6>
        </div>
        <span class="order-stats__title">
            {{$data['hold']}}
        </span>
    </a>
    <!-- End Card -->
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('picking_completed'))
<div class="col-sm-6 col-lg-3">
    <!-- Card -->
    <a class="order-stats order-stats_packaging" href="{{route('branch.orders.list',['pickingcompleted'])}}">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/packaging.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('picking_completed')}}</h6>
        </div>
        <span class="order-stats__title">
            {{$data['pickingcompleted']}}
        </span>
    </a>
    <!-- End Card -->
</div>
@endif


@if(\App\CPU\Helpers::module_permission_check_branch('out_for_delivery'))
<div class="col-sm-6 col-lg-3">
    <!-- Card -->
    <a class="order-stats order-stats_out-for-delivery" href="{{route('branch.orders.list',['out_for_delivery'])}}">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/out-of-delivery.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('out_for_delivery')}}</h6>
        </div>
        <span class="order-stats__title">
            {{$data['out_for_delivery']}}
        </span>
    </a>
    <!-- End Card -->
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('delivered'))
<div class="col-sm-6 col-lg-3">
    <div class="order-stats order-stats_delivered cursor-pointer" onclick="location.href='{{route('branch.orders.list',['delivered'])}}'">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/delivered.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('delivered')}}</h6>
        </div>
        <span class="order-stats__title">{{$data['delivered']}}</span>
    </div>
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('cancelled'))
<div class="col-sm-6 col-lg-3">
    <div class="order-stats order-stats_canceled cursor-pointer" onclick="location.href='{{route('branch.orders.list',['canceled'])}}'">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/canceled.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('canceled')}}</h6>
        </div>
        <span class="order-stats__title h3">{{$data['canceled']}}</span>
    </div>
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('returned'))
<div class="col-sm-6 col-lg-3">
    <div class="order-stats order-stats_returned cursor-pointer" onclick="location.href='{{route('branch.orders.list',['returned'])}}'">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/returned.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('returned')}}</h6>
        </div>
        <span class="order-stats__title h3">{{$data['returned']}}</span>
    </div>
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('failed_to_delivery'))
<div class="col-sm-6 col-lg-3">
    <div class="order-stats order-stats_failed cursor-pointer" onclick="location.href='{{route('branch.orders.list',['failed'])}}'">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/failed-to-deliver.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('failed to delivery')}}</h6>
        </div>
        <span class="order-stats__title h3">{{$data['failed']}}</span>
    </div>
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('refund_pending'))
<div class="col-sm-6 col-lg-3">
    <div class="order-stats order-stats_delivered cursor-pointer" onclick="location.href='{{route('branch.refund-section.refund.list',['pending'])}}'">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 1V4" stroke="#F4A261" stroke-width="2" stroke-linecap="round"/>
                <path d="M12 20V23" stroke="#F4A261" stroke-width="2" stroke-linecap="round"/>
                <path d="M6 4H18" stroke="#E9C46A" stroke-width="2" stroke-linecap="round"/>
                <path d="M6 20H18" stroke="#E9C46A" stroke-width="2" stroke-linecap="round"/>
                <path d="M6 4C6 8 10 10 10 12C10 14 6 16 6 20" stroke="#F4A261" stroke-width="2" stroke-linecap="round"/>
                <path d="M18 4C18 8 14 10 14 12C14 14 18 16 18 20" stroke="#F4A261" stroke-width="2" stroke-linecap="round"/>
            </svg>

            <h6 class="order-stats__subtitle">{{\App\CPU\translate('refund_Pending')}}</h6>
        </div>
        <span class="order-stats__title">{{$data['refund_pending']}}</span>
    </div>
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('refund_approved'))
<div class="col-sm-6 col-lg-3">
    <div class="order-stats order-stats_delivered cursor-pointer" onclick="location.href='{{route('branch.refund-section.refund.list',['approved'])}}'">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="12" cy="12" r="10" stroke="#2A9D8F" stroke-width="2" fill="none"/>
                <path d="M5 12L10 17L19 7" stroke="#2A9D8F" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>

            <h6 class="order-stats__subtitle">{{\App\CPU\translate('refund_Approved')}}</h6>
        </div>
        <span class="order-stats__title">{{$data['refund_approved']}}</span>
    </div>
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('refund_pickup'))
<div class="col-sm-6 col-lg-3">
    <div class="order-stats order-stats_delivered cursor-pointer" onclick="location.href='{{route('branch.refund-section.refund.list',['approved'])}}'">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="#2A9D8F" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
              <path d="M21 16V8a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v8"/>
              <path d="M3 16h18"/>
              <path d="M8 16v4h8v-4"/>
              <path d="M12 12v4"/>
            </svg>


            <h6 class="order-stats__subtitle">{{\App\CPU\translate('refund_Pickup')}}</h6>
        </div>
        <span class="order-stats__title">{{$data['refund_picup']}}</span>
    </div>
</div>
@endif

@if(\App\CPU\Helpers::module_permission_check_branch('refund_refunded'))
<div class="col-sm-6 col-lg-3">
    <div class="order-stats order-stats_delivered cursor-pointer" onclick="location.href='{{route('branch.refund-section.refund.list',['refunded'])}}'">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 2V6" stroke="#0077B6" stroke-width="2" stroke-linecap="round"/>
                <path d="M12 18V22" stroke="#0077B6" stroke-width="2" stroke-linecap="round"/>
                <path d="M16 6H9C7 6 6 8 6 10C6 12 7 14 9 14H15C17 14 18 16 18 18C18 20 17 22 15 22H8" stroke="#0096C7" stroke-width="2" stroke-linecap="round"/>
                <path d="M19 3L16 6L19 9" stroke="#48CAE4" stroke-width="2" stroke-linecap="round"/>
            </svg>

            <h6 class="order-stats__subtitle">{{\App\CPU\translate('refund_Refunded')}}</h6>
        </div>
        <span class="order-stats__title">{{$data['refund_refunded']}}</span>
    </div>
</div>
@endif

<!--<div class="col-sm-6 col-lg-3">-->
<!--    <div class="order-stats order-stats_delivered cursor-pointer" onclick="location.href='{{route('branch.support-ticket.view')}}'">-->
<!--         <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">-->
<!--            <img width="20" src="{{asset('/public/assets/back-end/img/returned.png')}}" alt="">-->
<!--            <h6 class="order-stats__subtitle">{{\App\CPU\translate('support-ticket')}}</h6>-->
<!--        </div>-->

<!--        <span class="order-stats__title">{{$data['pendint_Tickets']}} / {{$data['total_tickets']}}</span>-->
<!--    </div>-->
<!--</div>-->

@if(\App\CPU\Helpers::module_permission_check_branch('refund_rejected'))
<div class="col-sm-6 col-lg-3">
    <div class="order-stats order-stats_delivered cursor-pointer" onclick="location.href='{{route('branch.refund-section.refund.list',['rejected'])}}'">
        <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="12" cy="12" r="10" stroke="#E63946" stroke-width="2" fill="none"/>
                <path d="M15 9L9 15" stroke="#E63946" stroke-width="2" stroke-linecap="round"/>
                <path d="M9 9L15 15" stroke="#E63946" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('refund_Rejected')}}</h6>
        </div>
        <span class="order-stats__title">{{$data['refund_rejected']}}</span>
    </div>
</div>
@endif

<div class="col-sm-6 col-lg-3">
    <div class="order-stats order-stats_delivered cursor-pointer" onclick="location.href='{{route('branch.support-ticket.view')}}'">
         <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">
            <img width="20" src="{{asset('/public/assets/back-end/img/returned.png')}}" alt="">
            <h6 class="order-stats__subtitle">{{\App\CPU\translate('support-ticket')}}</h6>
        </div>

        <span class="order-stats__title">{{$data['pendint_Tickets']}}/{{$data['total_tickets']}}</span>
    </div>
</div>


<!--@if(\App\CPU\Helpers::module_permission_check_branch('refund_rejected'))-->
<!--<div class="col-sm-6 col-lg-3">-->
    <!--<div class="order-stats order-stats_delivered cursor-pointer" onclick="location.href='{{route('branch.support-ticket.view')}}'">-->
    <!--     <div class="order-stats__content" style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};">-->
    <!--        <img width="20" src="{{asset('/public/assets/back-end/img/returned.png')}}" alt="">-->
    <!--        <h6 class="order-stats__subtitle">{{\App\CPU\translate('support-ticket')}}</h6>-->
    <!--    </div>-->

    <!--    <span class="order-stats__title">{{$data['pendint_Tickets']}} / {{$data['total_tickets']}}</span>-->
    <!--</div>-->
<!--</div>-->




<!--@endif-->