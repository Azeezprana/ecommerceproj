<div class="row align-items-center border-bottom pb-3 mb-3">

    {{-- Left Section: Order Info --}}
    <div class="col-12 col-md-6 d-flex flex-column gap-1">
        <h5 class="mb-0">
            {{ translate('Order#') }} {{ $order['id'] }}
        </h5>
        <p class="fs-12 mb-0 text-muted">
            {{ date('d M, Y h:i A', strtotime($order->created_at)) }}
        </p>

        {{-- Order Status --}}
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <h6 class="mb-0">{{ translate('Order_Status') }}:</h6>
            @if($order['order_status']=='failed' || $order['order_status']=='canceled')
                <span class="badge bg-danger rounded-pill">
                    {{translate($order['order_status'] =='failed' ? 'Failed To Deliver' : $order['order_status'])}}
                </span>
            @elseif($order['order_status']=='confirmed' || $order['order_status']=='processing' || $order['order_status']=='delivered')
                <span class="badge bg-success rounded-pill">
                    {{ $order['shipping_delivery_type'] == 'self_pickup' 
                        ? 'PickedUp' 
                        : translate($order['order_status'] == 'processing' ? 'packaging' : $order['order_status']) 
                    }}
                </span>
            @else
                <span class="badge bg-info rounded-pill">
                    {{translate($order['order_status'])}}
                </span>
            @endif
        </div>
    </div>

    {{-- Right Section: Payment, Code, Action --}}
    <div class="col-12 col-md-6 d-flex flex-column gap-2 mt-3 mt-md-0 text-md-end">

        {{-- Payment Status --}}
        <div class="d-flex gap-2 align-items-center justify-content-md-end flex-wrap">
            <h6 class="mb-0">{{ translate('Payment_Status') }}:</h6>
            <span class="{{ $order['payment_status']=='unpaid' ? 'text-danger' : 'text-dark' }}">
                {{ translate($order['payment_status']) }}
            </span>
        </div>

        {{-- Verification Code --}}
        @if($order['verification_code'])
        <div class="d-flex gap-2 align-items-center justify-content-md-end flex-wrap">
            <h6 class="mb-0">{{ translate('Verification_Code') }}:</h6>
            <span class="text-success">{{ $order['verification_code'] }}</span>
        </div>
        @endif

        {{-- Cancel Order Button --}}
        <div class="d-flex justify-content-md-end">
            @if(($order['payment_method']=='cash_on_delivery' || $order['payment_method']=='adcb') && ($order['order_status']=='pending'))
                @if($cancellation_reasons_flag ?? 0 == 1)
                    <a href="javascript:void(0);" 
                       title="{{ translate('Cancel') }}" 
                       data-bs-toggle="modal" 
                       data-bs-target="#cancellationReasonModel"
                       onclick="setOrderId({{ $order['id'] }})"
                       class="btn btn-danger btn-sm">
                        <i class="bi bi-trash"></i> {{ translate('cancel_order') }}
                    </a>
                @else
                    <a href="javascript:" title="{{ translate('Cancel') }}"
                       onclick="route_alert('{{ route('order-cancel',[$order->id]) }}','{{ translate('want_to_cancel_this_order?') }}')"
                       class="btn btn-danger btn-sm">
                        <i class="bi bi-trash"></i> {{ translate('cancel_order') }}
                    </a>
                @endif
            @else
                <button class="btn btn-danger btn-sm" disabled title="{{ translate('Cancel') }}" onclick="cancel_message()">
                    <i class="bi bi-trash"></i> {{ translate('cancel_order') }}
                </button>
            @endif
        </div>
    </div>
</div>
<div class="mt-4">
    <nav>
        <div class="nav nav-nowrap gap-3 gap-xl-4 nav--tabs hide-scrollbar">
            <a href="{{ route('account-order-details', ['id'=>$order->id]) }}" class="{{Request::is('account-order-details')  ? 'active' :''}}">{{translate('Order_Summary')}}</a>
            <!--<a href="{{ route('account-order-details-seller-info', ['id'=>$order->id]) }}" class="{{Request::is('account-order-details-seller-info')  ? 'active' :''}}">{{translate('Seller_Info')}}</a>-->
            <a href="{{ route('account-order-details-delivery-man-info', ['id'=>$order->id]) }}" class="{{Request::is('account-order-details-delivery-man-info')  ? 'active' :''}}" >{{translate('Delivery_Man_Info')}}</a>
            <a href="{{route('track-order.order-wise-result-view',['order_id'=>$order['id']])}}" class="{{Request::is('track-order/order-wise-result-view*')  ? 'active' :''}}" >{{translate('Track_Order')}}</a>
             <a href="{{ route('create-refund-form', ['id'=>$order->id]) }}" class="{{Request::is('create-refund-form')  ? 'active' :''}}" >{{translate('refund')}} / {{translate('replacement')}}</a>
        </div>
    </nav>
</div>
