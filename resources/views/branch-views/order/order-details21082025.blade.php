@extends('layouts.back-end.app-branch')

@section('title', \App\CPU\translate('Order Details'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>

      .otp-input-wrapper .otp-digit {
        width: 45px;
        height: 50px;
        font-size: 22px;
        border: 1px solid #ced4da;
        border-radius: 6px;
      }
    </style>
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Title -->
        <div class="mb-4">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{asset('/public/assets/back-end/img/all-orders.png')}}" alt="">
                {{\App\CPU\translate('order_details')}}
            </h2>
        </div>
        <!-- End Page Title -->

        <div class="row gy-3" id="printableArea">
            <div class="col-lg-8 col-xl-9">
                <!-- Card -->
                <div class="card h-100">
                    <!-- Body -->
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-10 justify-content-between mb-4">
                            <div class="d-flex flex-column gap-10">
                                <h4 class="text-capitalize">{{\App\CPU\translate('Order_ID')}} #{{$order['id']}}</h4>
                                <div class="">
                                    <i class="tio-date-range"></i> {{date('d M Y H:i:s',strtotime($order['created_at']))}}
                                </div>

                                <div class="d-flex flex-wrap gap-10">
                                    <div class="badge-soft-info font-weight-bold d-flex align-items-center rounded py-1 px-2"> {{\App\CPU\translate('linked_orders')}} ({{$linked_orders->count()}}) : </div>
                                    @foreach($linked_orders as $linked)
                                        <a href="{{route('branch.orders.details',[$linked['id']])}}"
                                           class="btn btn-info rounded py-1 px-2">{{$linked['id']}}</a>
                                    @endforeach
                                </div>
                            </div>
                            <div class="text-sm-right">
                                <div class="d-flex flex-wrap gap-10">
                                    <div class="">
                                        @if (isset($shipping_address['latitude']) && isset($shipping_address['longitude']))
                                            <button class="btn btn--primary px-4" data-toggle="modal" data-target="#locationModal"><i
                                                    class="tio-map"></i> {{\App\CPU\translate('show_locations_on_map')}}</button>
                                        @else
                                            <button class="btn btn-warning px-4">
                                                <i class="tio-map"></i> {{\App\CPU\translate('shipping_address_has_been_given_below')}}
                                            </button>
                                        @endif
                                    </div>
                                    <a class="btn btn--primary px-4" target="_blank"
                                       href={{route('branch.orders.generate-invoice',[$order['id']])}}>
                                        <i class="tio-print mr-1"></i> {{\App\CPU\translate('Print')}} {{\App\CPU\translate('invoice')}}
                                    </a>
                                </div>
                                <div class="d-flex flex-column gap-2 mt-3">
                                    <!-- Order status -->
                                    <div class="order-status d-flex justify-content-sm-end gap-10 text-capitalize">
                                        <span class="title-color">{{\App\CPU\translate('Status')}}: </span>
                                        @if($order['order_status']=='pending')
                                            <span class="badge badge-soft-info font-weight-bold radius-50 d-flex align-items-center py-1 px-2">{{str_replace('_',' ',$order['order_status'])}}</span>
                                        @elseif($order['order_status']=='failed')
                                            <span class="badge badge-danger font-weight-bold radius-50 d-flex align-items-center py-1 px-2">{{str_replace('_',' ',$order['order_status'] == 'failed' ? 'Failed to Deliver' : '')}}
                                            </span>
                                        @elseif($order['order_status']=='processing' || $order['order_status']=='out_for_delivery')
                                            <span class="badge badge-soft-warning font-weight-bold radius-50 d-flex align-items-center py-1 px-2">
                                                {{str_replace('_',' ',$order['order_status'] == 'processing' ? 'Packaging' : $order['order_status'])}}
                                            </span>
                                        @elseif($order['order_status']=='confirmed')
                                            <span class="badge badge-soft-success font-weight-bold radius-50 d-flex align-items-center py-1 px-2">
                                                {{str_replace('_',' ',$order['order_status'])}}
                                            </span>
                                        @elseif($order['order_status']=='delivered')
                                            <span class="badge badge-soft-success font-weight-bold radius-50 d-flex align-items-center py-1 px-2">
                                                {{$order['shipping_delivery_type']=='self_pickup' ? \App\CPU\translate('Picked Up') : str_replace('_',' ',$order['order_status'])}}
                                            </span>
                                        @else
                                            <span class="badge badge-soft-danger font-weight-bold radius-50 d-flex align-items-center py-1 px-2">
                                                {{str_replace('_',' ',$order['order_status'])}}
                                            </span>
                                        @endif
                                    </div>

                                    <!-- Payment Method -->
                                    <div class="payment-method d-flex justify-content-sm-end gap-10 text-capitalize">
                                        <span class="title-color">{{\App\CPU\translate('Payment')}} {{\App\CPU\translate('Method')}} :</span>
                                        <strong>{{\App\CPU\translate($order['payment_method'])}}</strong>
                                    </div>

                                    <!-- reference-code -->
                                    @if($order->payment_method != 'cash_on_delivery' && $order->payment_method != 'pay_by_wallet')
                                        <div class="reference-code d-flex justify-content-sm-end gap-10 text-capitalize">
                                            <span class="title-color">{{\App\CPU\translate('Reference')}} {{\App\CPU\translate('Code')}} :</span>
                                            <strong>{{str_replace('_',' ',$order['transaction_ref'])}} {{ $order->payment_method == 'offline_payment' ? '('.$order->payment_by.')':'' }}</strong>
                                        </div>
                                    @endif

                                    <!-- Payment Status -->
                                    <div class="payment-status d-flex justify-content-sm-end gap-10">
                                        <span class="title-color">{{\App\CPU\translate('Payment_Status')}}:</span>
                                        @if($order['payment_status']=='paid')
                                            <span class="text-success font-weight-bold">
                                                {{\App\CPU\translate('Paid')}}
                                            </span>
                                        @else
                                            <span class="text-danger font-weight-bold">
                                                {{\App\CPU\translate('Unpaid')}}
                                            </span>
                                        @endif
                                    </div>
                                    
                                    <!-- picking hold reason -->
                                    @if($order->order_status == 'hold')
                                    <div class="payment-status d-flex justify-content-sm-end gap-10">
                                        <span class="title-color">{{\App\CPU\translate('hold_Reason')}}:</span>
                                        
                                        <span class="text-danger font-weight-bold">
                                            {{\App\CPU\translate($order->hold_order_comments ?? '')}}
                                        </span>
                                       
                                    </div>
                                    @endif

                                    @if($order->payment_method == 'offline_payment')
                                        <div class="col-md-12 payment-status d-flex justify-content-sm-end gap-10">
                                            <span class="title-color">{{\App\CPU\translate('Payment_Note')}}:</span>
                                            <span>
                                                {{ $order->payment_note }}
                                            </span>
                                        </div>
                                    @endif

                                    @if(\App\CPU\Helpers::get_business_settings('order_verification'))
                                        <span class="ml-2 ml-sm-3">
                                            <b>
                                                {{\App\CPU\translate('order_verification_code')}} : {{$order['verification_code']}}
                                            </b>
                                        </span>
                                    @endif
                                    
                                    @if(isset($order['order_generation_on']))
                                    <div class="order-type d-flex justify-content-sm-end gap-10 text-capitalize">
                                        <span class="title-color">{{\App\CPU\translate('Order')}} {{\App\CPU\translate('From')}} :</span>
                                        <strong>{{\App\CPU\translate(strtoupper($order['order_generation_on']))??''}}</strong>
                                    </div>
                                    @endif
                                    
                                     <!-- Order Platform -->
                                    @if(isset($order['order_generation_on']) && $order['order_generation_on'] != 'web')
                                        @if($order->order_platform != null && $order->order_platform != "")
                                            <div class="order-type d-flex justify-content-sm-end gap-10 text-capitalize">
                                                <span class="title-color">{{ \App\CPU\translate('Mobile') }} {{ \App\CPU\translate('Type') }} :</span>
                                                <strong>{{ $order['order_platform'] ?? '' }}</strong>
                                            </div>
                                        @endif
                                    @endif
                                    
                                    
                                    <!-- Order Type -->
                                     @if($order->shipping_delivery_type !=null||$order->shipping_delivery_type !="")
                                    <div class="order-type d-flex justify-content-sm-end gap-10 text-capitalize">
                                        <span class="title-color">{{\App\CPU\translate('Order')}} {{\App\CPU\translate('Type')}} :</span>
                                        <strong>{{\App\CPU\translate($order['shipping_delivery_type'])??''}}</strong>
                                    </div>
                                    @endif
                                    
                                    <!-- Delivery Date -->
                                    @if(isset($order['delivery_date']) && date('Y', strtotime($order['delivery_date'])) >= 2000)
                                        <div class="order-type d-flex justify-content-sm-end gap-10 text-capitalize">
                                            <span class="title-color">{{\App\CPU\translate('delivery')}} {{\App\CPU\translate('date')}} :</span>
                                            <span class="text-success font-weight-bold">{{ date('d M, Y', strtotime($order->delivery_date))??'' }}</span>
                                        </div>
                                    @endif
                                    
                                    

                                    
                                    <!-- Delivery Time -->
                                    @if(isset($order['time_slot_id']))
                                        @php($timeslot = App\Model\TimeSlot::find($order['time_slot_id']))
                                        @if($timeslot)
                                            <div class="order-type d-flex justify-content-sm-end gap-10 text-capitalize">
                                                <span class="title-color">{{ \App\CPU\translate('Delivery') }} {{ \App\CPU\translate('Time') }}:</span>
                                                <span class="text-success font-weight-bold">
                                                    {{ date('h:i A', strtotime($timeslot->start_time)) }} - {{ date('h:i A', strtotime($timeslot->end_time)) }}
                                                </span>
                                            </div>
                                        @endif
                                    @endif
                                    
                                     <!-- Coupon Code -->

                                    @if(isset($order['coupon_code']) && $order['coupon_code'] !== '0')

                                        <div class="order-type d-flex justify-content-sm-end gap-10 text-capitalize">
                                            <span class="title-color">{{ \App\CPU\translate('Coupon') }} {{ \App\CPU\translate('Code') }}:</span>
                                            <span class="text-success font-weight-bold">
                                                {{ \App\CPU\translate($order['coupon_code']??'') }} 
                                            </span>
                                        </div> 
                                        
                                    @endif
                                     
                                </div>
                            </div>
                        </div>

                        <!-- Order Note -->
                        
                        <div>
                            @if($order->order_status=='canceled')
                                        @if ($order->cancel_reason_id !=null||$order->cancel_reason_id !="")
                                        <?php
                                        $cancel_reason=App\Model\CancellationReason::where(['id'=>$order->cancel_reason_id])->first();
                                        ?>
                                        
                                            @if($order->cancel_reason_id==0)
                                            <div class="payment-status d-flex justify-content-sm-end gap-10">
                                                <span class="title-color">{{\App\CPU\translate('cancel_reason')}}:</span>
                                               
                                                     <div style="white-space: normal; word-break: break-word;" class="text-danger font-weight-bold">
                                                        {{$order->cancel_reason}}
                                                   </div>
                                                           
                                            </div>
                                            @else
                                            <div class="payment-status d-flex justify-content-sm-end gap-10">
                                                <span class="title-color">{{\App\CPU\translate('cancel_reason')}}:</span>
                                                    <div style="white-space: normal; word-break: break-word;" class="text-danger font-weight-bold">
                                                        {{ $cancel_reason['reason'] }}
                                                    </div>  
                                            </div>
                                            @endif
                                        @endif
                                    @endif

                        </div>
                        <div class="mb-5">
                            @if ($order->order_note !=null)
                                <div class="d-flex align-items-center gap-10">
                                    <strong class="c1 bg-soft--primary text-capitalize py-1 px-2">
                                        # {{\App\CPU\translate('note')}} :
                                    </strong>
                                    <div style="white-space: normal; word-break: break-word;">{{$order->order_note}}</div>
                                </div>
                            @endif
                        </div>

                        <div class="table-responsive datatable-custom">
                            <table class="table fz-12 table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                                <thead class="thead-light thead-50 text-capitalize">
                                <tr>
                                    <th>{{\App\CPU\translate('SL')}}</th>
                                    <th>{{\App\CPU\translate('Item Details')}}</th>
                                    <th>{{\App\CPU\translate('Variations')}}</th>
                                    <th>{{\App\CPU\translate('Tax')}}</th>
                                    <th>{{\App\CPU\translate('Discount')}}</th>
                                    <th>{{\App\CPU\translate('Price')}}</th>
                                    @if($order->partially_picked_status==1)
                                    <th>{{\App\CPU\translate('remaining_qty')}}</th>
                                    @endif
                                    @if($order->partially_picked_status==1)
                                    <th>{{\App\CPU\translate('picked_qty')}}</th>
                                    @endif
                                </tr>
                                </thead>

                                <tbody>
                                @php($subtotal=0)
                                @php($total=0)
                                @php($shipping=0)
                                @php($discount=0)
                                @php($tax=0)
                                @php($row=0)

                                @foreach($order->details as $key=>$detail)
                                    @if($detail->product_all_status)
                                        <tr @if(isset($detail->product_all_status['free_product_status']) && $detail->product_all_status['free_product_status'] == 1 && $detail['price']==0) class="bg-soft-success text-dark" @endif>
                                            <td>{{ ++$row }}</td>
                                            <td>
                                                <div class="media align-items-center gap-10 position-relative">
                                                    <img class="avatar avatar-60 rounded"
                                                         onerror="this.src='{{asset('public/assets/back-end/img/160x160/img2.jpg')}}'"
                                                         src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$detail->product_all_status['thumbnail']}}"
                                                         alt="Image Description">
                                                        @if(isset($detail->product_all_status['free_product_status']) && $detail->product_all_status['free_product_status'] == 1 && $detail['price'] == 0)
                                                            {{-- FREE SVG badge in top-left corner --}}
                                                            <svg viewBox="0 0 100 100" class="position-absolute" style="top: -12px; left: -22px; width: 45px; height: 45px; z-index: 2;">
                                                                <circle cx="50" cy="50" r="45" fill="#28a745" stroke="#fff" stroke-width="4" stroke-dasharray="5,5"/>
                                                                <text x="50%" y="55%" text-anchor="middle" fill="#fff" font-size="16" font-weight="bold" font-family="Arial" dy=".3em">FREE</text>
                                                            </svg>
                                                            
                                                        @endif
                                                    <div>
                                                        <h6 class="title-color" style="word-wrap: break-word !important;overflow-wrap: break-word !important;white-space: normal !important;">{{ $detail->product_all_status['name'] }}</h6>
                                                        <div><strong>{{\App\CPU\translate('Price')}} :</strong> {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($detail['price']))}}</div>
                                                        <div><strong>{{\App\CPU\translate('Qty')}} :</strong> {{$detail->qty}}</div>
                                                    </div>
                                                </div>
                                                @if($detail->product_all_status->digital_product_type == 'ready_after_sell')
                                                    <button type="button" class="btn btn-sm btn--primary mt-2" title="File Upload" data-toggle="modal" data-target="#fileUploadModal-{{ $detail->id }}" onclick="modalFocus('fileUploadModal-{{ $detail->id }}')">
                                                        <i class="tio-file-outlined"></i> {{\App\CPU\translate('File')}}
                                                    </button>
                                                @endif
                                            </td>
                                            <td>{{$detail['variant']}}</td>
                                            <td>
                                                {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($detail['tax']))}}
                                                @if($detail->product_all_status->tax_model == 'include')
                                                    <span class="ml-2" data-toggle="tooltip" data-placement="top" title="{{\App\CPU\translate('tax_included')}}">
                                                        <img class="info-img" src="{{asset('/public/assets/back-end/img/info-circle.svg')}}" alt="img">
                                                    </span>
                                                @endif
                                            </td>
                                            <td>{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($detail['discount']))}}</td>
                                            @php($subtotal=$detail['price']*$detail->qty+$detail['tax']-$detail['discount'])
                                            <td>{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($subtotal))}}</td>
                                            @if($order->partially_picked_status==1)
                                            <td>
                                                {{$detail->qty-$detail->partially_picked_qty??'0'}}
                                            </td>
                                            @endif
                                            @if($order->partially_picked_status==1)
                                            <td>
                                                {{$detail->partially_picked_qty??'0'}}
                                            </td>
                                            @endif
                                        </tr>
                                        @php($discount+=$detail['discount'])
                                        @php($tax+=$detail['tax'])
                                        @php($total+=$subtotal)
                                        <!-- End Media -->
                                    @endif
                                    @php($sellerId=$detail->seller_id)

                                    @if(isset($detail->product_all_status->digital_product_type) && $detail->product_all_status->digital_product_type == 'ready_after_sell')
                                        <div class="modal fade" id="fileUploadModal-{{ $detail->id }}" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <form action="{{ route('branch.orders.digital-file-upload-after-sell') }}" method="post" enctype="multipart/form-data">
                                                        @csrf
                                                        <div class="modal-body">
                                                            @if($detail->digital_file_after_sell)
                                                                <div class="mb-4">
                                                                    {{\App\CPU\translate('uploaded_file')}} :
                                                                    <a href="{{ asset('storage/app/public/product/digital-product/'.$detail->digital_file_after_sell) }}"
                                                                       class="btn btn-success btn-sm" title="Download" download><i class="tio-download"></i> {{\App\CPU\translate('Download')}}</a>
                                                                </div>
                                                            @else
                                                                <h4 class="text-center">File not found!</h4>
                                                            @endif
                                                            @if($detail->seller_id == 1)
                                                                <input type="file" name="digital_file_after_sell" class="form-control">
                                                                <div class="mt-1 text-info">{{\App\CPU\translate('File type: jpg, jpeg, png, gif, zip, pdf')}}</div>
                                                                <input type="hidden" value="{{ $detail->id }}" name="order_id">
                                                            @endif
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">{{\App\CPU\translate('Close')}}</button>
                                                            @if($detail->seller_id == 1)
                                                                <button type="submit" class="btn btn--primary">{{\App\CPU\translate('Upload')}}</button>
                                                            @endif
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                        @php($shipping=$order['shipping_cost'])
                        @php($coupon_discount=$order['discount_amount'])
                        @php($subtotal=0)
                        @php($total=0)
                        @foreach($order->details as $key=>$detail)
                            @php($subtotal=$detail['price']*$detail->qty+$detail['tax']-$detail['discount'])
                            @php($total+=$subtotal)
                        @endforeach
                        <hr />
                        <div class="row justify-content-md-end mb-3">
                            <div class="col-md-9 col-lg-8">
                                <dl class="row gy-1 text-sm-right">
                                    
                                     <dt class="col-5">{{\App\CPU\translate('sub_total')}}</dt>
                                    <dd class="col-6 title-color">
                                        <strong>{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($total))}}</strong>
                                    </dd>
                                    
                                    
                                    
                                    
                                    <dt class="col-5">{{\App\CPU\translate('Shipping')}}</dt>
                                    <dd class="col-6 title-color">
                                        <strong>{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($shipping))}}</strong>
                                    </dd>

                                    <dt class="col-5">{{\App\CPU\translate('coupon_discount')}}</dt>
                                    <dd class="col-6 title-color">
                                        - {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($coupon_discount))}}
                                    </dd>
                                    
                                    <dt class="col-5">{{\App\CPU\translate('wallet')}}</dt>
                                    <dd class="col-6 title-color">
                                        - {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($order->wallet_amount_paid))}}
                                    </dd>

                                    @if($order['coupon_discount_bearer'] == 'inhouse' && !in_array($order['coupon_code'], [0, NULL]))
                                        <!--<dt class="col-5">{{\App\CPU\translate('coupon_discount')}} ({{\App\CPU\translate('admin_bearer')}})</dt>-->
                                        <!--<dd class="col-6 title-color">-->
                                        <!--    + {{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($coupon_discount))}}-->
                                        <!--</dd>-->
                                    @endif
                                    
                                     <dt class="col-5"><strong>{{\App\CPU\translate('Amount_Paid')}}</strong></dt>
                                    <dd class="col-6 title-color">
                                        <strong>{{\App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($total+$shipping-$coupon_discount-$order->wallet_amount_paid))}}</strong>
                                    </dd>
                                   
                                    <dt class="col-5">{{\App\CPU\translate('Mode_of_Payment')}}</dt>
                                    <dd class="col-6 title-color">
                                        <strong>  {{\App\CPU\translate($order['payment_method'])}}</strong>
                                     
                                    </dd>
                                   
                                </dl>
                                <!-- End Row -->
                            </div>
                        </div>
                        <!-- End Row -->
                        <!--<div class="d-flex justify-content-between align-items-center p-2 border rounded bg-light shadow-sm">-->
                        <!--    <dt class="fw-bold text-primary">-->
                        <!--        {{ \App\CPU\translate('Order Amount') }}-->
                        <!--    </dt>-->
                        <!--    <dd class="text-success fs-5 fw-bold m-0">-->
                        <!--        {{ \App\CPU\BackEndHelper::set_symbol(\App\CPU\BackEndHelper::usd_to_currency($order->order_amount)) }}-->
                        <!--    </dd>-->
                        <!--</div>-->
                    </div>
                    <!-- End Body -->
                </div>
                <!-- End Card -->
            </div>

            <div class="col-lg-4 col-xl-3 d-flex flex-column gap-3">
                <div class="card">
                    <div class="card-body text-capitalize d-flex flex-column gap-4">
                        <h4 class="mb-0 text-center">{{\App\CPU\translate('Order_&_Shipping_Info')}}</h4>
                        <div class="">
                            <label class="font-weight-bold title-color fz-14">{{\App\CPU\translate('Order Status')}}</label>
                            <select name="order_status" onchange="order_status(this.value)"
                                    class="status form-control" data-id="{{$order['id']}}">
                                @if(\App\CPU\Helpers::module_permission_check_branch('pending'))
                                <option
                                    value="pending" {{$order->order_status == 'pending'?'selected':''}} > {{\App\CPU\translate('Pending')}}</option>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('confirmed'))
                                <option
                                    value="confirmed" {{$order->order_status == 'confirmed'?'selected':''}} > {{\App\CPU\translate('Confirmed')}}</option>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('processing'))
                                <option
                                    value="processing" {{$order->order_status == 'processing'?'selected':''}} >{{\App\CPU\translate('Packaging')}} </option>
                                @endif
                                @if($order['shipping_delivery_type']!='self_pickup')
                                @if(\App\CPU\Helpers::module_permission_check_branch('picking'))
                                <option
                                    value="picking" {{$order->order_status == 'picking'?'selected':''}} >{{\App\CPU\translate('picking')}} </option>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('hold'))
                                <option
                                    value="hold" {{$order->order_status == 'hold'?'selected':''}} >{{\App\CPU\translate('hold')}} </option>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('picking_completed'))
                                <option class="text-capitalize"
                                    value="partially_picked" {{$order->order_status == 'partially_picked'?'selected':''}} >{{\App\CPU\translate('partially_picked')}} </option>
                                <option class="text-capitalize"
                                    value="pickingcompleted" {{$order->order_status == 'pickingcompleted'?'selected':''}} >{{\App\CPU\translate('picking_completed')}} </option>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('out_for_delivery'))
                                <option class="text-capitalize"
                                        value="out_for_delivery" {{$order->order_status == 'out_for_delivery'?'selected':''}} >{{\App\CPU\translate('out_for_delivery')}} </option>
                                @endif
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check_branch('ready_for_pickup'))
                                <option value="ready_for_pickup" {{$order->order_status == 'ready_for_pickup'?'selected':''}} >{{\App\CPU\translate('Ready For Pickup')}} </option>
                                @endif
                                @if(\App\CPU\Helpers::module_permission_check_branch('delivered'))
                                <option
                                    value="delivered" {{$order->order_status == 'delivered'?'selected':''}} >{{$order['shipping_delivery_type']=='self_pickup' ? \App\CPU\translate('Picked Up') : \App\CPU\translate('Delivered')}} </option>
                                @endif
                                @if($order['shipping_delivery_type']!='self_pickup')
                                @if(\App\CPU\Helpers::module_permission_check_branch('returned'))
                                <option
                                    value="returned" {{$order->order_status == 'returned'?'selected':''}} > {{\App\CPU\translate('Returned')}}</option>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('failed_to_delivery'))
                                <option
                                    value="failed" {{$order->order_status == 'failed'?'selected':''}} >{{\App\CPU\translate('Failed_to_Deliver')}} </option>
                                @endif
                                
                                @if(\App\CPU\Helpers::module_permission_check_branch('cancelled'))
                                <option
                                    value="canceled" {{$order->order_status == 'canceled'?'selected':''}} >{{\App\CPU\translate('Canceled')}} </option>
                                @endif
                                @endif
                            </select>
                        </div>

                        @if(\App\CPU\Helpers::module_permission_check_branch('payment_status'))
                        <div class="">
                            <label class="font-weight-bold title-color fz-14">{{\App\CPU\translate('Payment_Status')}}</label>
                            <select name="payment_status" class="payment_status form-control" data-id="{{$order['id']}}">
                                <option
                                    onclick="route_alert('{{route('branch.orders.payment-status',['id'=>$order['id'],'payment_status'=>'paid'])}}','Change status to paid ?')"
                                    href="javascript:"
                                    value="paid" {{$order->payment_status == 'paid'?'selected':''}} >
                                    {{\App\CPU\translate('Paid')}}
                                </option>
                                <option value="unpaid" {{$order->payment_status == 'unpaid'?'selected':''}} >
                                    {{\App\CPU\translate('Unpaid')}}
                                </option>
                            </select>
                        </div>
                        @endif
                        @if($physical_product)
                        <ul class="list-unstyled list-unstyled-py-4">
                            <li>
                                <label class="font-weight-bold title-color fz-14">
                                    {{\App\CPU\translate('shipping_type')}}
                                    ({{\App\CPU\translate(str_replace('_',' ',$order->shipping_type))}})
                                </label>
                                @if ($order->shipping_type == 'order_wise')
                                    <label class="font-weight-bold title-color fz-14">
                                        {{\App\CPU\translate('shipping')}} {{\App\CPU\translate('method')}}
                                        ({{$order->shipping ? \App\CPU\translate(str_replace('_',' ',$order->shipping->title)) :\App\CPU\translate('no_shipping_method_selected')}})
                                    </label>
                                @endif

                                <select class="form-control text-capitalize" name="delivery_type" onchange="choose_delivery_type(this.value)">
                                    <option value="0">
                                        {{\App\CPU\translate('choose_delivery_type')}}
                                    </option>

                                    <option value="self_delivery" {{$order->delivery_type=='self_delivery'?'selected':''}}>
                                        {{\App\CPU\translate('by_self_delivery_man')}}
                                    </option>
                                    <option value="third_party_delivery" {{$order->delivery_type=='third_party_delivery'?'selected':''}} >
                                        {{\App\CPU\translate('by_third_party_delivery_service')}}
                                    </option>
                                </select>
                            </li>
                            <li class="choose_delivery_man">
                                <label class="font-weight-bold title-color fz-14">
                                    {{\App\CPU\translate('choose_delivery_man')}}
                                </label>
                                <select class="form-control text-capitalize js-select2-custom" name="delivery_man_id" onchange="addDeliveryMan(this.value)">
                                    <option
                                        value="0">{{\App\CPU\translate('select')}}</option>
                                    @foreach($delivery_men as $deliveryMan)
                                        <option
                                            value="{{$deliveryMan['id']}}" {{$order['delivery_man_id']==$deliveryMan['id']?'selected':''}}>
                                            {{$deliveryMan['f_name'].' '.$deliveryMan['l_name'].' ('.$deliveryMan['phone'].' )'}}
                                        </option>
                                    @endforeach
                                </select>
                            </li>
                            <li class="choose_delivery_man">
                                <label class="font-weight-bold title-color fz-14">
                                    {{\App\CPU\translate('deliveryman_will_get')}} ({{ session('currency_symbol') }})
                                </label>
                                <input type="number" id="deliveryman_charge" onkeyup="amountDateUpdate(this, event)" value="{{ $order->deliveryman_charge }}" name="deliveryman_charge" class="form-control" placeholder="Ex: 20" required>
                            </li>
                            <li class="choose_delivery_man">
                                <label class="font-weight-bold title-color fz-14">
                                    {{\App\CPU\translate('expected_delivery_date')}}
                                </label>
                                <input type="date" onchange="amountDateUpdate(this, event)" value="{{ $order->expected_delivery_date }}" name="expected_delivery_date" id="expected_delivery_date" class="form-control" required>
                            </li>
                            <li class=" mt-2" id="by_third_party_delivery_service_info">
                                <span>
                                    {{\App\CPU\translate('delivery_service_name')}} : {{$order->delivery_service_name}}
                                </span>
                                <span class="float-right">
                                    <a href="javascript:" onclick="choose_delivery_type('third_party_delivery')">
                                        <i class="tio-edit"></i>
                                    </a>
                                </span>
                                <br>
                                <span>
                                    {{\App\CPU\translate('tracking_id')}} : {{$order->third_party_delivery_tracking_id}}
                                </span>
                            </li>
                            <li class="choose_picker_man">
                                <label class="font-weight-bold title-color fz-14">
                                    {{ \App\CPU\translate('choose_picker_man') }}
                                </label>
                                <select class="form-control text-capitalize js-select2-custom" name="picker_man_id"
                                    onchange="addPickerMan(this.value)">
                                    <option value="0">{{ \App\CPU\translate('select') }}</option>
                                    @foreach ($picker_men as $pickerMan)
                                        <option value="{{ $pickerMan['id'] }}"
                                            {{ $order['picker_man_id'] == $pickerMan['id'] ? 'selected' : '' }}>
                                            {{ $pickerMan['f_name'] . ' ' . $pickerMan['l_name'] . ' (' . $pickerMan['phone'] . ' )' }}
                                        </option>
                                    @endforeach
                                </select>
                            </li>
                        </ul>
                        @endif
                    </div>
                </div>

                <!-- Card -->
                <div class="card">
                    <!-- Body -->
                    @if($order->customer)
                        <div class="card-body">
                            <h4 class="mb-4 d-flex gap-2">
                                <img src="{{asset('/public/assets/back-end/img/seller-information.png')}}" alt="">
                                {{\App\CPU\translate('Customer_information')}}
                            </h4>
                            <div class="media flex-wrap gap-3">
                                <div class="">
                                    <img class="avatar rounded-circle avatar-70"
                                         onerror="this.src='{{asset('public/assets/front-end/img/image-place-holder.png')}}'"
                                         src="{{asset('storage/app/public/profile/'.$order->customer->image)}}"
                                         alt="Image">
                                </div>
                                <div class="media-body d-flex flex-column gap-1">
                                    <span class="title-color"><strong>{{$order->customer['f_name'].' '.$order->customer['l_name']}} </strong></span>
                                    <span class="title-color"> <strong>{{\App\Model\Order::where('customer_id',$order['customer_id'])->count()}}</strong> {{\App\CPU\translate('orders')}}</span>
                                    <span class="title-color break-all"><strong>{{$order->customer['phone']}}</strong></span>
                                    <span class="title-color break-all">{{$order->customer['email']}}</span>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="card-body">
                            <div class="media">
                                <span>{{\App\CPU\translate('no_customer_found')}}</span>
                            </div>
                        </div>
                    @endif
                    <!-- End Body -->
                </div>
                <!-- End Card -->

                <!-- Card -->
                @if($physical_product)
                <div class="card">
                    <!-- Body -->
                    @if($order->customer)
                        <div class="card-body">
                            <h4 class="mb-4 d-flex gap-2">
                                <img src="{{asset('/public/assets/back-end/img/seller-information.png')}}" alt="">
                                {{\App\CPU\translate('shipping_address')}}
                            </h4>

                            @if($order->shippingAddress)
                                @php($shipping_address=$order->shippingAddress)
                            @else
                                @php($shipping_address=json_decode($order['shipping_address_data']))
                            @endif

                            <div class="d-flex flex-column gap-2">
                                <div>
                                    <span>{{\App\CPU\translate('Name')}} :</span>
                                    <strong>{{$shipping_address? $shipping_address->contact_person_name : ''}}</strong>
                                </div>
                                <div>
                                    <span>{{\App\CPU\translate('Contact')}}:</span>
                                    <strong>{{$shipping_address ? $shipping_address->phone  : ''}}</strong>
                                </div>
                                <div>
                                    <span>{{\App\CPU\translate('City')}}:</span>
                                    <strong>{{$shipping_address ? $shipping_address->city : ''}}</strong>
                                </div>
                                <div>
                                    <span>{{\App\CPU\translate('Area')}}:</span>
                                    <strong>{{$shipping_address ? $shipping_address->area : ''}}</strong>
                                </div>
                                <div>
                                    <span>{{\App\CPU\translate('zip_code')}} :</span>
                                    <strong>{{$shipping_address ? $shipping_address->zip  : ''}}</strong>
                                </div>
                                <div class="d-flex align-items-start gap-2">
                                    <!-- <span>{{\App\CPU\translate('address')}} :</span> -->
                                    <img src="{{asset('/public/assets/back-end/img/location.png')}}" alt="">
                                    {{$shipping_address ? $shipping_address->city  : \App\CPU\translate('empty')}}
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="card-body">
                            <div class="media align-items-center">
                                <span>{{\App\CPU\translate('no_shipping_address_found')}}</span>
                            </div>
                        </div>
                    @endif
                    <!-- End Body -->
                </div>
                @endif
                <!-- End Card -->

                <!-- Card -->
                <div class="card">
                    <!-- Body -->
                    @if($order->customer)
                        <div class="card-body">
                            <h4 class="mb-4 d-flex gap-2">
                                <img src="{{asset('/public/assets/back-end/img/seller-information.png')}}" alt="">
                                {{\App\CPU\translate('billing_address')}}
                            </h4>

                            @if($order->billingAddress)
                                @php($billing=$order->billingAddress)
                            @else
                                @php($billing=json_decode($order['billing_address_data']))
                            @endif

                            <div class="d-flex flex-column gap-2">
                                <div>
                                    <span>{{\App\CPU\translate('Name')}} :</span>
                                    <strong>{{$billing ? $billing->contact_person_name : ''}}</strong>
                                </div>
                                <div>
                                    <span>{{\App\CPU\translate('Contact')}}:</span>
                                    <strong>{{$billing ? $billing->phone  : ''}}</strong>
                                </div>
                                <div>
                                    <span>{{\App\CPU\translate('City')}}:</span>
                                    <strong>{{$billing ? $billing->city : ''}}</strong>
                                </div>
                                <div>
                                    <span>{{\App\CPU\translate('Area')}}:</span>
                                    <strong>{{$billing ? $billing->area : ''}}</strong>
                                </div>
                                <div>
                                    <span>{{\App\CPU\translate('zip_code')}} :</span>
                                    <strong>{{$billing ? $billing->zip  : ''}}</strong>
                                </div>
                                <div class="d-flex align-items-start gap-2">
                                    <!-- <span>{{\App\CPU\translate('address')}} :</span> -->
                                    <img src="{{asset('/public/assets/back-end/img/location.png')}}" alt="">
                                    {{$billing ? $billing->city  : ''}}
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="card-body">
                            <div class="media align-items-center">
                                <span>{{\App\CPU\translate('no_billing_address_found')}}</span>
                            </div>
                        </div>
                    @endif
                    <!-- End Body -->
                </div>
                <!-- End Card -->

                <!-- Card -->
                <div class="card">
                    <div class="card-body">
                        <h4 class="mb-4 d-flex gap-2">
                            <img src="{{asset('/public/assets/back-end/img/shop-information.png')}}" alt="">
                            {{\App\CPU\translate('Shop_Information')}}
                        </h4>


                        <div class="media">
                            @if($order->seller_is == 'admin')
                                <div class="mr-3">
                                    <img class="avatar rounded avatar-70" onerror="this.src='https://6valley.6amtech.com/public/assets/front-end/img/image-place-holder.png'"
                                         src="{{asset("storage/app/public/company/$company_web_logo")}}" alt="">
                                </div>

                                <div class="media-body d-flex flex-column gap-2">
                                    <h5>{{ $company_name }}</h5>
                                    <span class="title-color"><strong>{{ $total_delivered }}</strong> {{\App\CPU\translate('Orders Served')}}</span>
                                </div>
                            @else
                                @if(!empty($order->seller->shop))
                                    <div class="mr-3">
                                        <img class="avatar rounded avatar-70" onerror="this.src='https://6valley.6amtech.com/public/assets/front-end/img/image-place-holder.png'"
                                             src="{{asset('storage/app/public/shop')}}/{{$order->seller->shop->image}}" alt="">
                                    </div>
                                    <div class="media-body d-flex flex-column gap-2">
                                        <h5>{{ $order->seller->shop->name }}</h5>
                                        <span class="title-color"><strong>{{ $total_delivered }}</strong> {{\App\CPU\translate('Orders Served')}}</span>
                                        <span class="title-color"> <strong>{{ $order->seller->shop->contact }}</strong></span>
                                        <div class="d-flex align-items-start gap-2">
                                            <img src="{{asset('/public/assets/back-end/img/location.png')}}" class="mt-1" alt="">
                                            {{ $order->seller->shop->address }}
                                        </div>
                                    </div>
                                @else
                                    <div class="card-body">
                                        <div class="media align-items-center">
                                            <span>{{\App\CPU\translate('no_data_found')}}</span>
                                        </div>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
                <!-- End Card -->
            </div>
        </div>
        <!-- End Row -->
    </div>

    <!--Show locations on map Modal -->
    <div class="modal fade" id="locationModal" tabindex="-1" role="dialog" aria-labelledby="locationModalLabel">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"
                        id="locationModalLabel">{{\App\CPU\translate('location')}} {{\App\CPU\translate('data')}}</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                            aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12 modal_body_map">
                            <div class="location-map" id="location-map">
                                <div class="w-100 __h-400px" id="location_map_canvas"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End Modal -->

    <!--Show delivery info Modal -->
    <div class="modal" id="shipping_chose" role="dialog" tabindex="-1" >
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{\App\CPU\translate('update_third_party_delivery_info')}}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12">
                            <form action="{{route('branch.orders.update-deliver-info')}}" method="POST">
                                @csrf
                                <input type="hidden" name="order_id" value="{{$order['id']}}">
                                <div class="card-body">
                                    <div class="form-group">
                                        <label for="">{{\App\CPU\translate('delivery_service_name')}}</label>
                                        <input class="form-control" type="text" name="delivery_service_name" value="{{$order['delivery_service_name']}}" id="" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="">{{\App\CPU\translate('tracking_id')}} ({{\App\CPU\translate('optional')}})</label>
                                        <input class="form-control" type="text" name="third_party_delivery_tracking_id" value="{{$order['third_party_delivery_tracking_id']}}" id="">
                                    </div>
                                    <button class="btn btn--primary" type="submit">{{\App\CPU\translate('update')}}</button>
                                </div>
                            </form>
                        </div>
                    </div>


                </div>
            </div>
        </div>
    </div>
    <!-- End Modal -->
    
    
     <!-- OTP Verification Modal -->

    <div class="modal fade" id="otpVerificationModal" tabindex="-1" aria-labelledby="otpVerificationModalLabel" aria-hidden="true">

      <div class="modal-dialog modal-sm modal-dialog-centered">

        <div class="modal-content">

          <form id="otpVerifyForm">

            @csrf

            <div class="modal-header">

              <h5 class="modal-title" id="otpVerificationModalLabel">Verify OTP</h5>

              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

            </div>

    

            <div class="modal-body text-center">

              <p class="mb-3">Enter the 6-digit OTP sent to the customer’s phone.</p>

              <div class="d-flex justify-content-center gap-2 otp-input-wrapper">

                <input type="text" class="form-control text-center otp-digit" maxlength="1" pattern="\d*" inputmode="numeric">

                <input type="text" class="form-control text-center otp-digit" maxlength="1" pattern="\d*" inputmode="numeric">

                <input type="text" class="form-control text-center otp-digit" maxlength="1" pattern="\d*" inputmode="numeric">

                <input type="text" class="form-control text-center otp-digit" maxlength="1" pattern="\d*" inputmode="numeric">

                <input type="text" class="form-control text-center otp-digit" maxlength="1" pattern="\d*" inputmode="numeric">

                <input type="text" class="form-control text-center otp-digit" maxlength="1" pattern="\d*" inputmode="numeric">

              </div>

              <input type="hidden" name="otp" id="otpInput">

              <div class="text-danger mt-2" id="otpError" style="display: none;"></div>

            </div>

    

            <div class="modal-footer justify-content-between">

              <button type="button" class="btn btn-secondary" onclick="resendOTP()">

                  <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>

                  <span class="button-text">Resend OTP</span>

              </button>

              <button type="submit" class="btn btn-primary">

                  <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>

                  <span class="button-text">Verify OTP</span>

              </button>

            </div>

          </form>

        </div>

      </div>

    </div>

    <!-- End Modal -->
@endsection

@push('script_2')
    <script>
        $(document).on('change', '.payment_status', function () {
            var id = $(this).attr("data-id");
            var value = $(this).val();
            Swal.fire({
                title: '{{\App\CPU\translate('Are you sure Change this')}}?',
                text: "{{\App\CPU\translate('You will not be able to revert this')}}!",
                showCancelButton: true,
                confirmButtonColor: '#377dff',
                cancelButtonColor: 'secondary',
                confirmButtonText: '{{\App\CPU\translate('Yes, Change it')}}!'
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: "{{route('branch.orders.payment-status')}}",
                        method: 'POST',
                        data: {
                            "id": id,
                            "payment_status": value
                        },
                        success: function (data) {
                            if(data.customer_status==0)
                            {
                                toastr.warning('{{\App\CPU\translate('Account has been deleted, you can not change the status!')}}!');
                                // location.reload();
                            }else
                            {
                                toastr.success('{{\App\CPU\translate('Status Change successfully')}}');
                                location.reload();
                            }
                        }
                    });
                }
            })
        });

        function order_status(status) {
            var capitalizedStatus = status.charAt(0).toUpperCase() + status.slice(1);
            @if($order['order_status']=='delivered')
            Swal.fire({
                title: '{{\App\CPU\translate('Order is already delivered, and transaction amount has been disbursed, changing status can be the reason of miscalculation')}}!',
                text: "{{\App\CPU\translate('Think before you proceed')}}.",
                showCancelButton: true,
                confirmButtonColor: '#377dff',
                cancelButtonColor: 'secondary',
                confirmButtonText: '{{\App\CPU\translate('Yes, Change it')}}!'
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: "{{route('branch.orders.status')}}",
                        method: 'POST',
                        data: {
                            "id": '{{$order['id']}}',
                            "order_status": status
                        },
                        success: function (data) {

                            if (data.success == 0) {
                                toastr.success('{{\App\CPU\translate('Order is already delivered, You can not change it')}} !!');
                                // location.reload();
                            } else {

                                if(data.payment_status == 0){
                                    toastr.warning('{{\App\CPU\translate('Before delivered you need to make payment status paid!')}}!');
                                    // location.reload();
                                }else if(data.customer_status==0)
                                {
                                    toastr.warning('{{\App\CPU\translate('Account has been deleted, you can not change the status!')}}!');
                                    // location.reload();
                                }
                                else{
                                    toastr.success('{{\App\CPU\translate('Status Change successfully')}}!');
                                    location.reload();
                                }
                            }

                        }
                    });
                }
            })
            @else
                if(status=='canceled'){
                    debugger;
                    Swal.fire({
                        title: '{{\App\CPU\translate('Do you want the status to be changed to ')}}'+ capitalizedStatus +'?',
                        text: "{{\App\CPU\translate('You will not be able to revert this')}}!",
                        showCancelButton: true,
                        confirmButtonColor: '#377dff',
                        cancelButtonColor: 'secondary',
                        confirmButtonText: '{{\App\CPU\translate('Yes, Change it')}}!'
                    }).then((result) => {
                        if (result.value) {
                            setOrderId('{{$order->id}}',status);
                            var modal = new bootstrap.Modal(document.getElementById('cancellationReasonModel'));
                            modal.show();
                        } else {
                            
                        }
                        
                    });
                }else if (status == 'delivered' && '{{$order->shipping_delivery_type}}' == 'self_pickup') {
                    if('{{$order->payment_status}}' == 'unpaid'){
                        toastr.warning('{{\App\CPU\translate('Before pickedup you need to make payment status paid!')}}!');
                        //location.reload();
                    }
                    Swal.fire({
                        title: '{{ \App\CPU\translate("Do you want to mark this order as Picked Up?") }}',
                        text: "{{ \App\CPU\translate('This action requires OTP verification') }}",
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#377dff',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '{{ \App\CPU\translate("Proceed") }}'

                    }).then((result) => {

                        if (result.value) {
                            // Show OTP Modal
                            var otpModal = new bootstrap.Modal(document.getElementById('otpVerificationModal'));
                            otpModal.show();
                        }
                    });
                }else{
                    Swal.fire({
                        title: '{{\App\CPU\translate('Are you sure Change this')}}?',
                        text: "{{\App\CPU\translate('You will not be able to revert this')}}!",
                        showCancelButton: true,
                        confirmButtonColor: '#377dff',
                        cancelButtonColor: 'secondary',
                        confirmButtonText: '{{\App\CPU\translate('Yes, Change it')}}!'
                    }).then((result) => {
                        if (result.value) {
                            $.ajaxSetup({
                                headers: {
                                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                                }
                            });
                            $.ajax({
                                url: "{{route('branch.orders.status')}}",
                                method: 'POST',
                                data: {
                                    "id": '{{$order['id']}}',
                                    "order_status": status
                                },
                                success: function (data) {
                                    if (data.success == 0) {
                                        toastr.success('{{\App\CPU\translate('Order is already delivered, You can not change it')}} !!');
                                        // location.reload();
                                    } else {
                                        if(data.payment_status == 0){
                                            toastr.warning('{{\App\CPU\translate('Before delivered you need to make payment status paid!')}}!');
                                            // location.reload();
                                        }else if(data.customer_status==0)
                                        {
                                            toastr.warning('{{\App\CPU\translate('Account has been deleted, you can not change the status!')}}!');
                                            // location.reload();
                                        }else{
                                            toastr.success('{{\App\CPU\translate('Status Change successfully')}}!');
                                            location.reload();
                                        }
                                    }
        
                                }
                            });
                        }
                    })
                }
            
            @endif
        }
    </script>
    <script>
        $( document ).ready(function() {
            let delivery_type = '{{$order->delivery_type}}';


            if(delivery_type === 'self_delivery'){
                $('.choose_delivery_man').show();
                $('#by_third_party_delivery_service_info').hide();
            }else if(delivery_type === 'third_party_delivery')
            {
                $('.choose_delivery_man').hide();
                $('#by_third_party_delivery_service_info').show();
            }else{
                $('.choose_delivery_man').hide();
                $('#by_third_party_delivery_service_info').hide();
            }
        });
    </script>
    <script>
        function choose_delivery_type(val)
        {

            if(val==='self_delivery')
            {
                $('.choose_delivery_man').show();
                $('#by_third_party_delivery_service_info').hide();
            }else if(val==='third_party_delivery'){
                $('.choose_delivery_man').hide();
                $('#deliveryman_charge').val(null);
                $('#expected_delivery_date').val(null);
                $('#by_third_party_delivery_service_info').show();
                $('#shipping_chose').modal("show");
            }else{
                $('.choose_delivery_man').hide();
                $('#by_third_party_delivery_service_info').hide();
            }

        }
    </script>
    <script>
        function addDeliveryMan(id) {
            $.ajax({
                type: "GET",
                url: '{{url('/')}}/branch/orders/add-delivery-man/{{$order['id']}}/' + id,
                data: {
                    'order_id': '{{$order['id']}}',
                    'delivery_man_id': id
                },
                success: function (data) {
                    if (data.status == true) {
                        toastr.success('Delivery man successfully assigned/changed', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                        location.reload();
                    } else {
                        toastr.error('Deliveryman man can not assign/change in that status', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }
                },
                error: function () {
                    toastr.error('Add valid data', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
            
        }
        
        
        function addPickerMan(id) {
            $.ajax({
                type: "GET",
                url: '{{ url('/') }}/branch/orders/add-picker-man/{{ $order['id'] }}/' + id,
                data: {
                    'order_id': '{{ $order['id'] }}',
                    'picker_man_id': id
                },
                success: function (data) {
                    if (data.status == true) {
                        toastr.success('Picker man successfully assigned/changed', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                        location.reload();
                    } else {
                        toastr.error('Pickerman man can not assign/change in that status', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }
                },
                error: function () {
                    toastr.error('Add valid data', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
        }

        function last_location_view() {
            toastr.warning('Only available when order is out for delivery!', {
                CloseButton: true,
                ProgressBar: true
            });
        }

        $(function () {
            $('[data-toggle="tooltip"]').tooltip()
        })

        function waiting_for_location() {
            toastr.warning('{{\App\CPU\translate('waiting_for_location')}}', {
                CloseButton: true,
                ProgressBar: true
            });
        }

        function amountDateUpdate(t, e){
            let field_name = $(t).attr('name');
            let field_val = $(t).val();

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
            $.ajax({
                url: "{{route('branch.orders.amount-date-update')}}",
                method: 'POST',
                data: {
                    'order_id': '{{$order['id']}}',
                    'field_name': field_name,
                    'field_val': field_val
                },
                success: function (data) {
                    if (data.status == true) {
                        toastr.success('Deliveryman charge add successfully', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    } else {
                        toastr.error('Failed to add deliveryman charge', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }
                },
                error: function () {
                    toastr.error('Add valid data', {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            });
        }
    </script>
    <script
        src="https://maps.googleapis.com/maps/api/js?key={{\App\CPU\Helpers::get_business_settings('map_api_key')}}&v=3.49"></script>
    <script>

        function initializegLocationMap() {
            var map = null;
            var myLatlng = new google.maps.LatLng({{$shipping_address->latitude ?? null}}, {{$shipping_address->longitude ?? null}});
            var dmbounds = new google.maps.LatLngBounds(null);
            var locationbounds = new google.maps.LatLngBounds(null);
            var dmMarkers = [];
            dmbounds.extend(myLatlng);
            locationbounds.extend(myLatlng);

            var myOptions = {
                center: myLatlng,
                zoom: 13,
                mapTypeId: google.maps.MapTypeId.ROADMAP,

                panControl: true,
                mapTypeControl: false,
                panControlOptions: {
                    position: google.maps.ControlPosition.RIGHT_CENTER
                },
                zoomControl: true,
                zoomControlOptions: {
                    style: google.maps.ZoomControlStyle.LARGE,
                    position: google.maps.ControlPosition.RIGHT_CENTER
                },
                scaleControl: false,
                streetViewControl: false,
                streetViewControlOptions: {
                    position: google.maps.ControlPosition.RIGHT_CENTER
                }
            };
            map = new google.maps.Map(document.getElementById("location_map_canvas"), myOptions);
            console.log(map);
            var infowindow = new google.maps.InfoWindow();

            @if($shipping_address && isset($shipping_address))
            var marker = new google.maps.Marker({
                position: new google.maps.LatLng({{$shipping_address->latitude}}, {{$shipping_address->longitude}}),
                map: map,
                title: "{{$order->customer['f_name']??""}} {{$order->customer['l_name']??""}}",
                icon: "{{asset('public/assets/front-end/img/customer_location.png')}}"
            });

            google.maps.event.addListener(marker, 'click', (function (marker) {
                return function () {
                    infowindow.setContent("<div class='float-left'><img class='__inline-5' src='{{asset('storage/app/public/profile/')}}{{$order->customer->image??""}}'></div><div class='float-right __p-10'><b>{{$order->customer->f_name??""}} {{$order->customer->l_name??""}}</b><br/>{{$shipping_address->address??""}}</div>");
                    infowindow.open(map, marker);
                }
            })(marker));
            locationbounds.extend(marker.getPosition());
            @endif

            google.maps.event.addListenerOnce(map, 'idle', function () {
                map.fitBounds(locationbounds);
            });
        }

        // Re-init map before show modal
        $('#locationModal').on('shown.bs.modal', function (event) {
            initializegLocationMap();
        });
    </script>
    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const otpDigits = document.querySelectorAll('.otp-digit');

            const otpHiddenInput = document.getElementById('otpInput');

            const otpError = document.getElementById('otpError');

            const form = document.getElementById('otpVerifyForm');

        

            // Auto move between OTP inputs

            otpDigits.forEach((input, index) => {

                input.addEventListener('input', () => {

                    if (input.value.length === 1 && index < otpDigits.length - 1) {

                        otpDigits[index + 1].focus();

                    }

                    collectOtp();

                });

        

                input.addEventListener('keydown', (e) => {

                    if (e.key === 'Backspace' && !input.value && index > 0) {

                        otpDigits[index - 1].focus();

                    }

                });

            });

        

            function collectOtp() {

                let otp = '';

                otpDigits.forEach(input => otp += input.value);

                otpHiddenInput.value = otp;

            }

        

            // Handle OTP Verification

            form.addEventListener('submit', function (e) {

                e.preventDefault();

        

                const otp = otpHiddenInput.value;

                const verifyBtn = form.querySelector('.btn-primary');

                const verifySpinner = verifyBtn.querySelector('.spinner-border');

                const verifyText = verifyBtn.querySelector('.button-text');

        

                if (!/^\d{6}$/.test(otp)) {

                    otpError.innerText = "Please enter a valid 6-digit OTP.";

                    otpError.style.display = 'block';

                    return;

                } else {

                    otpError.style.display = 'none';

                }

        

                verifySpinner.classList.remove('d-none');

                verifyText.innerText = 'Verifying...';

                verifyBtn.disabled = true;

        

                const orderId = '{{ $order->id }}';

        

                fetch('{{ route("branch.orders.verify-otp") }}', {

                    method: 'POST',

                    headers: {

                        'Content-Type': 'application/json',

                        'X-CSRF-TOKEN': '{{ csrf_token() }}'

                    },

                    body: JSON.stringify({ otp: otp, order_id: orderId })

                })

                .then(response => response.json())

                .then(async (data) => {

                    verifySpinner.classList.add('d-none');

                    verifyText.innerText = 'Verify OTP';

                    verifyBtn.disabled = false;

        

                    if (data.success) {

                        const result = await Swal.fire({

                            icon: 'success',

                            title: 'OTP Verified',

                            text: 'Congratulations! OTP is verified. Marking as Picked Up.',

                            confirmButtonText: 'OK',

                            allowOutsideClick: false,

                            allowEscapeKey: false,

                            allowEnterKey: false

                        });

        

                        if (result.value) {

                            location.reload();

                        }

                    } else {

                        otpError.innerText = data.message || 'Invalid OTP';

                        otpError.style.display = 'block';

                    }

                })

                .catch(error => {

                    console.error('Error verifying OTP:', error);

                    otpError.innerText = 'Something went wrong. Please try again.';

                    otpError.style.display = 'block';

                    verifySpinner.classList.add('d-none');

                    verifyText.innerText = 'Verify OTP';

                    verifyBtn.disabled = false;

                });

            });

        });

        

        // Resend OTP Function

        function resendOTP() {

            const resendBtn = document.querySelector('.btn-secondary');

            const resendSpinner = resendBtn.querySelector('.spinner-border');

            const resendText = resendBtn.querySelector('.button-text');

        

            resendSpinner.classList.remove('d-none');

            resendText.innerText = 'Sending...';

            resendBtn.disabled = true;

        

            const orderId = '{{ $order->id }}';

        

            fetch('{{ route("branch.orders.resend-otp") }}', {

                method: 'POST',

                headers: {

                    'Content-Type': 'application/json',

                    'X-CSRF-TOKEN': '{{ csrf_token() }}'

                },

                body: JSON.stringify({ order_id: orderId })

            })

            .then(response => response.json())

            .then(data => {

                resendSpinner.classList.add('d-none');

                resendText.innerText = 'Resend OTP';

                resendBtn.disabled = false;

        

                Swal.fire('OTP Sent', 'A new OTP has been sent to the customer.', 'info');

            })

            .catch(error => {

                console.error('Error resending OTP:', error);

                resendSpinner.classList.add('d-none');

                resendText.innerText = 'Resend OTP';

                resendBtn.disabled = false;

                Swal.fire('Failed', 'Could not resend OTP. Please try again.', 'error');

            });

        }

        </script>
@endpush
