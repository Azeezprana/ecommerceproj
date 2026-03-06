@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('refund_details'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        


        #imagePreview .img-wrapper {
            position: relative;
            display: inline-block;
        }
        #imagePreview img {
            height: 80px;
            width: 80px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #ccc;
        }
        .remove-btn {
            position: absolute;
            top: -5px;
            right: -5px;
            background: red;
            color: white;
            border-radius: 50%;
            border: none;
            font-size: 14px;
            width: 20px;
            height: 20px;
            line-height: 16px;
            text-align: center;
            cursor: pointer;
        }
        .filename-label {
            font-size: 12px;
            max-width: 80px;
            word-break: break-word;
            text-align: center;
        }
        
        
        .file-box {
          position: relative;
          margin: 5px;
        }
        
        .file-box img, .file-box .file-icon {
          width: 80px;
          height: 80px;
          object-fit: cover;
          border-radius: 6px;
          border: 1px solid #ddd;
          background: #f9f9f9;
          display: flex;
          align-items: center;
          justify-content: center;
        }
        
        .file-box .remove-btn {
          position: absolute;
          top: -5px;
          right: -5px;
          background: red;
          color: #fff;
          border: none;
          border-radius: 50%;
          width: 20px;
          height: 20px;
          font-size: 14px;
          cursor: pointer;
          z-index: 10;
        }
        
        .file-box .file-icon {
          font-size: 24px;
          color: #555;
          text-align: center;
          display: flex;
          flex-direction: column;
          justify-content: center;
        }
   
    </style>
@endpush
@section('content')

<div class="content container-fluid">
    @php($order = App\Model\Order::find($refund->order_id))
    @php($wallet_status = App\CPU\Helpers::get_business_settings('wallet_status'))
    @php($wallet_add_refund = App\CPU\Helpers::get_business_settings('wallet_add_refund'))

    <!-- Page Title -->
    <div class="mb-3">
        <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
            <img width="20" src="{{asset('/public/assets/back-end/img/refund_transaction.png')}}" alt="">
            {{\App\CPU\translate('refund_details')}}
        </h2>
    </div>
    <!-- End Page Title -->

    <div class="row gy-2">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row gy-1 justify-content-between align-items-center flex-grow-1">
                        <div class="col-md-3">
                            <h5 class="mb-0">{{\App\CPU\translate('refund_id')}} : {{$refund->id}}</h5>
                        </div>
                        <h5 class="col-md-3 text-capitalize mb-0">
                            {{\App\CPU\translate('refund_status')}}:
                            @if ($refund->status == 'pending')
                                <span  class="text--primary"> {{\App\CPU\translate($refund->status)}}</span>
                            @elseif($refund->status == 'approved')
                                <span class="text-success"> {{\App\CPU\translate($refund->status)}}</span>
                            @elseif($refund->status == 'pick_up')
                                <span class="text-info"> {{\App\CPU\translate($refund->status)}}</span>
                            @elseif($refund->status == 'refunded')
                                <span class="text-info"> {{\App\CPU\translate($refund->status)}}</span>
                            @elseif($refund->status == 'rejected')
                                <span class="text-danger"> {{\App\CPU\translate($refund->status)}}</span>
                            @endif
                        </h5>
                        <div class="col-md-6 d-flex justify-content-md-end">
                            <button class="btn btn--primary" data-toggle="modal" 
                                @if(auth('admin')->user()->admin_role_id != 1) disabled @endif
                                data-target="#refund-status">
                                {{ \App\CPU\translate('change_refund_status') }}
                            </button>
                            &emsp;
                            @if($refund->order_details->refund_request==4)
                            <a class="btn btn--primary" title="{{\App\CPU\translate('refund_invoice')}}"
                                                href="{{route('admin.orders.refund-invoice',[$order['id']])}}">
                                                <i class="tio-download-to"></i>{{\App\CPU\translate('refund_invoice')}}</a>
                            @endif
                        </div>
                    </div>
                </div>

                <?php

                    // 1️⃣ Total order product price (used for coupon distribution)
                    $total_product_price = 0;
                    
                    foreach ($order->details as $or_d) {
                        $item_subtotal =
                            ($or_d->price * $or_d->qty)
                            - $or_d->discount
                            + $or_d->tax;
                    
                        $total_product_price += $item_subtotal;
                    }
                    
                    // Safety check
                    if ($total_product_price <= 0 || $refund->order_details->qty <= 0) {
                        $refund_amount = 0;
                        return;
                    }
                    
                    // 2️⃣ Per-unit values
                    $unit_price    = $refund->order_details->price;
                    $unit_discount = $refund->order_details->discount / $refund->order_details->qty;
                    $unit_tax      = $refund->order_details->tax / $refund->order_details->qty;
                    
                    // 3️⃣ Refund subtotal (WITHOUT coupon)
                    $subtotal =
                        ($unit_price * $refund->order_details->refund_qty)
                        - ($unit_discount * $refund->order_details->refund_qty)
                        + ($unit_tax * $refund->order_details->refund_qty);
                    
                    $subtotal = round($subtotal, 2);
                    
                    // 4️⃣ Product-level coupon share (price based)
                    $product_total =
                        ($refund->order_details->price * $refund->order_details->qty)
                        - $refund->order_details->discount
                        + $refund->order_details->tax;
                    
                    $product_coupon_discount =
                        ($order->discount_amount * $product_total) / $total_product_price;
                    
                    // 5️⃣ Per-unit coupon → refunded qty
                    $per_unit_coupon =
                        $product_coupon_discount / $refund->order_details->qty;
                    
                    $coupon_discount =
                        $per_unit_coupon * $refund->order_details->refund_qty;
                    
                    $coupon_discount = round($coupon_discount, 2);
                    
                    // 6️⃣ Final refund amount
                    $refund_amount = round($subtotal - $coupon_discount, 2);
                    
                ?>
                <div class="card-body">
                    <div class="row gy-2">
                        <div class="col-sm-4 col-md-4 col-lg-2">
                            <div>
                                <img onerror="this.src='{{asset('public/assets/front-end/img/image-place-holder.png')}}'"
                                src="{{\App\CPU\ProductManager::product_image_path('thumbnail')}}/{{$refund->product!=null?$refund->product->thumbnail:''}}"
                                alt="VR Collection" >
                            </div>
                        </div>
                        <div class="col-sm-8 col-md-4 col-lg-6">
                            <h4>
                                @if ($refund->product!=null)
                                    <a href="{{route('admin.product.view',[$refund->product->id])}}">
                                        {{$refund->product->name}}
                                    </a>
                                @else
                                    {{\App\CPU\translate('product_name_not_found')}}
                                @endif
                            </h4>
                            <div class="mb-1">{{\App\CPU\translate('QTY')}} : {{$refund->order_details->refund_qty}}</div>
                            <div class="mb-1">{{\App\CPU\translate('price')}} : {{\App\CPU\Helpers::currency_converter($refund->order_details->price)}}</div>

                            @if ($refund->order_details->variant)
                                <div class="d-flex flex-wrap gap-1">
                                    <strong>{{\App\CPU\translate('Variation')}} : </strong>

                                    <div>{{$refund->order_details->variant}}</div>
                                </div>
                            @endif

                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="row justify-content-md-end mb-3">
                                <div class="col-md-10 col-lg-10">
                                    <dl class="row text-md-right">
                                        <dt class="col-md-7">{{\App\CPU\translate('total_price')}} : </dt>
                                        <dd class="col-md-5 ">
                                            <strong>{{\App\CPU\Helpers::currency_converter($refund->order_details->price*$refund->order_details->refund_qty)}}</strong>
                                        </dd>

                                        <dt class="col-md-7">{{\App\CPU\translate('total_discount')}} :</dt>
                                        <dd class="col-md-5 ">
                                            <strong>{{\App\CPU\Helpers::currency_converter(($refund->order_details->discount/$refund->order_details->qty)*$refund->order_details->refund_qty)}}</strong>
                                        </dd>

                                        <dt class="col-md-7">{{\App\CPU\translate('total_tax')}} :</dt>
                                        <dd class="col-md-5">
                                            <strong>{{\App\CPU\Helpers::currency_converter(($refund->order_details->tax/$refund->order_details->qty)*$refund->order_details->refund_qty)}}</strong>
                                        </dd>
                                    </dl>
                                    <!-- End Row -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="d-flex flex-wrap flex-column flex-md-row gap-10 justify-content-between">
                        <span class="title-color">{{\App\CPU\translate('subtotal')}} : {{\App\CPU\Helpers::currency_converter($subtotal)}}</span>
                        <span class="title-color">{{\App\CPU\translate('coupon_discount')}} : {{\App\CPU\Helpers::currency_converter($coupon_discount)}}</span>
                        <span class="title-color">{{\App\CPU\translate('total_refund_amount')}} : {{\App\CPU\Helpers::currency_converter($refund_amount)}}</span>
                    </div>

                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">{{\App\CPU\translate('refund_reason')}}</h4>
                </div>
                <div class="card-body">
                    <div class="col-12">
                        <p>
                            {{$refund->refund_reason}}
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">{{\App\CPU\translate('customer_attachment')}}</h4>
                </div>
                <div class="row">
                    <div  class="card-body">
                        @if ($refund->images !=null)
                            <div class="gallery grid-gallery">
                                @foreach (json_decode($refund->images) as $key => $photo)
                                    <a href="{{asset('storage/app/public/refund')}}/{{$photo}}" data-lightbox="mygallery">
                                        <img src="{{asset('storage/app/public/refund')}}/{{$photo}}" alt="">
                                    </a>
                                @endforeach
                            </div>

                        @else
                            <p>{{\App\CPU\translate('no_attachment_found')}}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">{{ \App\CPU\translate('admin_attachment') }}</h4>
                </div>
        
                <div class="row">
                    <div class="card-body">
                        @include('admin-views.refund.partials.file-gallery', ['documents' => $refundDocuments['approved'], 'title' => 'Approved Documents'])
                        @include('admin-views.refund.partials.file-gallery', ['documents' => $refundDocuments['refunded'], 'title' => 'Refunded Documents'])
                        @include('admin-views.refund.partials.file-gallery', ['documents' => $refundDocuments['rejected'], 'title' => 'Rejected Documents'])
        
                        @if(
                            (!$refundDocuments['approved'] || !$refundDocuments['approved']->documents) &&
                            (!$refundDocuments['refunded'] || !$refundDocuments['refunded']->documents) &&
                            (!$refundDocuments['rejected'] || !$refundDocuments['rejected']->documents)
                        )
                            <p>{{ \App\CPU\translate('no_attachment_found') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @if($refund->status != 'pending')
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">{{ \App\CPU\translate('assign_to_delivery_person') }}</h4>
                </div>
        
                <div class="card-body">
                    <form action="{{ route('admin.refund-section.refund.assign-deliveryman') }}" 
                          method="post" 
                          onsubmit="return deliveryman_validateForm()"  
                          name="deliverymanForm">
        
                        @csrf
                        <input type="hidden" name="order_detail_id" value="{{ $refund->order_details->id }}"/>
        
                        <div class="row gy-3">
                            
                            {{-- Delivery Man Select --}}
                            <div class="col-sm-6 col-md-4">
                                <label class="form-label">{{ \App\CPU\translate('select_deliveryman') }}  <span class="text-danger">*</span></label>
                                <select class="js-example-basic-single form-control" 
                                        name="delivery_man_id" 
                                        id="delivery_man_id">
                                    <option value="0" selected disabled>
                                        --- {{ \App\CPU\translate('Select') }} ---
                                    </option>
                                    @foreach ($delivery_man as $dm)
                                        <option 
                                            @if($refund->status != 'approved') disabled @endif
                                            value="{{ $dm['id'] }}" 
                                            {{ $dm['id'] == $refund->order_details->delivery_man_id ? 'selected' : '' }}>
                                            {{ $dm['f_name'] }} {{ $dm['l_name'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
        
                            {{-- Assign Button --}}
                            <div class="col-sm-6 col-md-3 d-flex align-items-end mb-3">
                                <button type="submit" class="btn btn--primary w-100">
                                    {{ \App\CPU\translate('Assign') }}
                                </button>
                            </div>
        
                            {{-- Delivery Man Info --}}
                            <div class="col-md-5">
                                <h5 class="mb-2">{{ \App\CPU\translate('deliveryman_info') }}</h5>
                                <?php
                                    $delivery_man_info = null;
                                    if(isset($refund->order_details->delivery_man_id)){
                                        $delivery_man_info = \App\Model\DeliveryMan::where('is_active', 1)
                                            ->where('id', $refund->order_details->delivery_man_id)
                                            ->first();
                                    }
                                ?>
                                <div><strong>{{ \App\CPU\translate('deliveryman_name') }}:</strong> 
                                    {{ $delivery_man_info ? $delivery_man_info->f_name . ' ' . $delivery_man_info->l_name : \App\CPU\translate('not_assigned') }}
                                </div>
                                <div><strong>{{ \App\CPU\translate('deliveryman_email') }}:</strong> 
                                    {{ $delivery_man_info ? $delivery_man_info->email : \App\CPU\translate('not_found') }}
                                </div>
                                <div><strong>{{ \App\CPU\translate('deliveryman_phone') }}:</strong> 
                                    {{ $delivery_man_info ? $delivery_man_info->phone : \App\CPU\translate('not_found') }}
                                </div>
                            </div>
                        </div>
                    </form>
                
                    {{-- Delivery Man Request Status --}}
                    <div class="mt-3">
                        <strong>
                            {{ \App\CPU\translate('deliveryman_status_request') }}: 
                            {{ $refund->delivery_man_refund_info ?? \App\CPU\translate('not_found') }}
                        </strong>
                    </div>
                </div>
            </div>
        </div>
        @endif
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">{{\App\CPU\translate('additional_information')}}</h4>
                </div>

                <div class="card-body">
                    <div class="row gy-2">
                        <div class="col-sm-6 col-md-4 d-flex flex-column gap-10">
                            <h5>{{\App\CPU\translate('seller_info')}} : </h5>

                            @if ($order->seller_is=='seller' && $order->seller!=null)
                                <div>{{\App\CPU\translate('seller_name')}} :
                                    <a class="text-dark"
                                    href="{{ route('admin.sellers.view', [$order->seller->id]) }}">
                                        {{$order->seller->f_name . ' '. $order->seller->l_name}}
                                    </a>
                                </div>
                                <div>{{\App\CPU\translate('seller_email')}} : <a
                                    class="text-dark"
                                    href="mailto:{{ $order->seller->email }}">{{$order->seller->email}}</a>
                                </div>
                                <div>{{\App\CPU\translate('seller_phone')}} :
                                    <a class="text-dark"
                                        href="tel:{{ $order->seller->phone }}">{{$order->seller->phone}}
                                    </a>
                                </div>
                            @elseif($order->seller_is=='admin')
                            <div>{{\App\CPU\translate('inhouse_product')}} </div>
                            @else
                                <div>{{\App\CPU\translate('seller_not_found')}} </div>
                            @endif
                        </div>

                        <div class="col-sm-6 col-md-4 d-flex flex-column gap-10">
                            <h5>{{\App\CPU\translate('deliveryman_info')}} : </h5>
                            <div>{{\App\CPU\translate('deliveryman_name')}} : {{$order->delivery_man!=null?$order->delivery_man->f_name . ' ' .$order->delivery_man->l_name:\App\CPU\translate('not_assigned')}}</div>
                            <div>{{\App\CPU\translate('deliveryman_email')}} : {{$order->delivery_man!=null?$order->delivery_man->email :\App\CPU\translate('not_found')}}</div>
                            <div>{{\App\CPU\translate('deliveryman_phone')}} : {{$order->delivery_man!=null?$order->delivery_man->phone :\App\CPU\translate('not_found')}}</div>
                        </div>

                        <div class="col-sm-6 col-md-4 d-flex flex-column gap-10">
                            <div>{{\App\CPU\translate('payment_method')}} : {{str_replace('_',' ',$order->payment_method)}}</div>
                            <div class="d-flex flex-wrap gap-2">{{\App\CPU\translate('order_details')}} : <a class="btn btn--primary btn-sm" href="{{route('admin.orders.details',['id'=>$order->id])}}">{{\App\CPU\translate('click_here')}}</a></div>
                            <div class="d-flex flex-wrap gap-2">
                                {{\App\CPU\translate('customer_details')}} :
                                @if ($refund->customer)
                                    <a class="btn btn--primary btn-sm"
                                        href="{{route('admin.customer.view',[$refund->customer->id])}}">
                                        {{\App\CPU\translate('click_here')}}
                                    </a>
                                @else
                                    <a class="btn btn-warning btn-sm"
                                        href="#">
                                        {{\App\CPU\translate('not_found')}}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">{{\App\CPU\translate('refund_status_changed_log')}}</h4>
                </div>

                <div class="table-responsive datatable-custom">
                    
                        <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100"
                               style="text-align: {{ Session::get('direction') === 'rtl' ? 'right' : 'left' }}">
                            <thead class="thead-light thead-50 text-capitalize">
                                <tr>
                                    <th>{{ \App\CPU\translate('SL') }}</th>
                                    <th>{{ \App\CPU\translate('changed_by') }}</th>
                                    <th>{{ \App\CPU\translate('date') }}</th>
                                    <th>{{ \App\CPU\translate('status') }}</th>
                                    <th>{{ \App\CPU\translate('note') }}</th>
                                </tr>
                            </thead>
                
                            <tbody>
                                {{-- Default first row --}}
                                <tr>
                                    <td>1</td>
                                    <td>{{ \App\CPU\translate('customer') }}</td>
                                    <td>{{ \Carbon\Carbon::parse($refund->created_at)->format('d M Y h:i A') }}</td>
                                    <td>{{ \App\CPU\translate('pending') }}</td>
                                    <td class="text-break">
                                        <div class="word-break max-w-360px">
                                            {{ $refund->refund_reason ?? '' }}
                                        </div>
                                    </td>
                                </tr>
                
                                {{-- Loop through refund statuses --}}
                                @foreach ($refund->refund_status as $key => $r_status)
                                    <tr>
                                        <td>{{ $key + 2 }}</td>
                                        <td>{{ $r_status->change_by }}</td>
                                        <td>{{ \Carbon\Carbon::parse($r_status->created_at)->format('d M Y h:i A') }}</td>
                                        <td>{{ \App\CPU\translate($r_status->status) }}</td>
                                        <td class="text-break">
                                            <div class="word-break max-w-360px">
                                                {{ $r_status->message }}
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    
                </div>

            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="refund-status" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{\App\CPU\translate('change_refund_status')}}</h5>
                <button id="payment_close" type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form action="{{route('admin.refund-section.refund.refund-status-update')}}" id='order_place' method="post" class="row" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" value="{{$refund->id}}">
                    <div class="form-group col-12">
                        <label class="input-label" for="">{{\App\CPU\translate('refund_status')}} <span class="text-danger">*</span></label>
                        <select name="refund_status" class="form-control" onchange="refund_status_change(this.value)">
                            <option
                            value="pending" {{$refund->status=='pending'?'selected':''}}>
                            {{ \App\CPU\translate('pending')}}
                        </option>
                        <option
                            value="approved" {{$refund->status=='approved'?'selected':''}}>
                            {{ \App\CPU\translate("approved")}}
                        </option>
                        <option
                            value="pick_up" {{$refund->status=='pick_up'?'selected':''}}>
                            {{ \App\CPU\translate("pick_up")}}
                        </option>
                        <option
                            value="refunded" {{$refund->status=='refunded'?'selected':''}}>
                            {{ \App\CPU\translate("refunded")}}
                        </option>
                        <option
                            value="rejected" {{$refund->status=='rejected'?'selected':''}}>
                            {{ \App\CPU\translate("rejected")}}
                        </option>
                        </select>
                    </div>

                    <div class="form-group col-12" id="approved">
                        <label class="input-label" for="">{{\App\CPU\translate('approved_note')}} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="approved_note" name="approved_note">
                    </div>
                    <div class="form-group col-12" id="pick_up">
                        <label class="input-label" for="">{{\App\CPU\translate('pickup_note')}} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="pickup_note" name="pickup_note">
                    </div>
                    <div class="form-group col-12" id="rejected">
                        <label class="input-label" for="">{{\App\CPU\translate('rejected_note')}} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="rejected_note" name="rejected_note">
                    </div>

                    <div class="form-group col-12" id="payment_option">
                        <label class="input-label" for="">{{\App\CPU\translate('payment_method')}} <span class="text-danger">*</span></label>
                        <select class="form-control" name="payment_method" id="payment_method">
                            <option value="cash">{{\App\CPU\translate('cash')}}</option>
                            <option value="digitally_paid">{{\App\CPU\translate('digitally_paid')}}</option>
                            @if ($wallet_status == 1 && $wallet_add_refund == 1)
                                <option value="customer_wallet">{{\App\CPU\translate('customer_wallet')}}</option>
                            @endif
                        </select>
                    </div>
                    <div class="form-group col-12" id="refunded">
                        <label class="input-label" for="">{{\App\CPU\translate('payment_info')}} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="payment_info" name="payment_info">
                    </div>
                    
                    <!-- FILE UPLOAD -->
                    <div class="form-group col-12">
                      <label for="fileUpload" class="form-label">Upload Files</label>
                    
                      <div class="custom-file">
                        <input type="file" class="custom-file-input" id="fileUpload" name="imageUpload[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip,.rar,image/*,application/*">
                        <label class="custom-file-label" for="fileUpload" id="fileLabel">Choose Files</label>
                      </div>
                    
                      <small class="form-text text-muted">Max 3 files. JPG, PNG, PDF, DOCX, XLSX. Max 2MB each.</small>
                      <div id="fileError" class="text-danger mt-1"></div>
                      <div id="previewArea" class="d-flex flex-wrap gap-2 mt-2"></div>
                    </div>

                    <div class="form-group col-12">
                        <button class="btn btn--primary float-right" type="submit">{{\App\CPU\translate('submit')}}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@push('script_2')

<script>
    $( document ).ready(function() {

        $('#approved').hide();
        $("#approved_note").prop("required", false);
        $('#rejected').hide();
        $("#rejected_note").prop("required", false);
        $('#payment_option').hide();
        $("#payment_method").prop("required", false);
        $('#refunded').hide();
        $("#payment_info").prop("required", false);
        $('#documents').show();
        $('#pick_up').hide();
        $("#pickup_note").prop("required", false);
});
function refund_status_change(val)
{
    if(val === 'approved'){
        $('#rejected').hide();
        $("#rejected_note").prop("required", false);
        $('#refunded').hide();
        $("#payment_info").prop("required", false);
        $('#payment_option').hide();
        $("#payment_method").prop("required", false);

        $('#approved').show();
        $("#approved_note").prop("required", true);
        
        $('#documents').show();
        $('#files_upload').show();
        
        $('#pick_up').hide();
        $("#pickup_note").prop("required", false);

    }else if(val === 'rejected'){
        $('#approved').hide();
        $("#approved_note").prop("required", false);
        $('#refunded').hide();
        $("#payment_info").prop("required", false);
        $('#payment_option').hide();
        $("#payment_method").prop("required", false);

        $('#rejected').show();
        $("#rejected_note").prop("required", true);
        
        $('#pick_up').hide();
        $("#pickup_note").prop("required", false);
        
        $('#documents').show();
        $('#files_upload').show();

    }else if(val === 'refunded')
    {
        Swal.fire({
            title: 'Are you sure! After refunded you can not change it!!',
            type: 'warning',
        });

        $('#approved').hide();
        $("#approved_note").prop("required", false);
        $('#rejected').hide();
        $("#rejected_note").prop("required", false);

        $('#refunded').show();
        $("#payment_info").prop("required", true);
        $('#payment_option').show();
        $("#payment_method").prop("required", true);
        
        $('#pick_up').hide();
        $("#pickup_note").prop("required", false);
        
        $('#documents').show();
        $('#files_upload').show();
    }else if(val === 'pick_up')
    {

        $('#approved').hide();
        $("#approved_note").prop("required", false);
        $('#pick_up').show();
        $("#pickup_note").prop("required", true);
        $('#rejected').hide();
        $("#rejected_note").prop("required", false);
        

        $('#refunded').hide();
        $("#payment_info").prop("required", false);
        $('#payment_option').hide();
        $("#payment_method").prop("required", false);
        $('#documents').show();
        $('#files_upload').show();
    }else{
        $('#approved').hide();
        $("#approved_note").prop("required", false);
        $('#rejected').hide();
        $("#rejected_note").prop("required", false);
        $('#pick_up').hide();
        $("#pickup_note").prop("required", false);

        $('#refunded').hide();
        $("#payment_info").prop("required", false);
        $('#payment_option').hide();
        $("#payment_method").prop("required", false);
        
        $('#documents').hide();
        $('#files_upload').hide();
    }
}
</script>
    <script>
        function refund_stats_update(val) {
            let id = '{{$refund->id}}'
            Swal.fire({
            title: '{{\App\CPU\translate('Are_you_sure?')}}',
            text: '{{\App\CPU\translate('You_want_to_change_refund_status!!')}}',
            type: 'warning',
            showCancelButton: true,
            cancelButtonColor: 'default',
            confirmButtonColor: '#161853',
            cancelButtonText: 'No',
            confirmButtonText: 'Yes',
            reverseButtons: true
        }).then((result) => {
            if (result.value) {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            $.post({
                url: '{{route('admin.refund-section.refund.refund-status-update')}}',
                data: {
                    id:id,
                    status:val,
                },
                success: function (data) {
                    //console.log(data);
                    if(data === 'success'){
                        toastr.success('{{\App\CPU\translate('refund_status_updated_successfully!!')}}!', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }else{
                        toastr.warning('{{\App\CPU\translate('it is already refunded, you can not change it!!')}}!', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }
                },
            });
        }
        })
        };
    </script>
    <!-- FontAwesome for PDF icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script>
        let selectedFiles = [];
        
        const fileInput = document.getElementById('fileUpload');
        const fileLabel = document.getElementById('fileLabel');
        const previewArea = document.getElementById('previewArea');
        const errorDiv = document.getElementById('fileError');
        
        fileInput.addEventListener('change', function (e) {
          const files = Array.from(e.target.files);
          errorDiv.innerText = '';
          let newFiles = [];
        
          for (let file of files) {
            if (file.size > 2 * 1024 * 1024) {
              errorDiv.innerText += `${file.name} is larger than 2MB.\n`;
              continue;
            }
            if (selectedFiles.length + newFiles.length >= 3) {
              errorDiv.innerText += `Maximum 3 files allowed.\n`;
              break;
            }
            newFiles.push(file);
          }
        
          selectedFiles.push(...newFiles);
          updateFileInput();
          updateLabel();
          renderPreviews();
        });
        
        function updateFileInput() {
          const dataTransfer = new DataTransfer();
          selectedFiles.forEach(file => dataTransfer.items.add(file));
          fileInput.files = dataTransfer.files;
        }
        
        function updateLabel() {
          fileLabel.innerText = selectedFiles.length > 0 ? `${selectedFiles.length} file${selectedFiles.length > 1 ? 's' : ''}` : 'Choose Files';
        }
        
        function renderPreviews() {
          previewArea.innerHTML = '';
          selectedFiles.forEach((file, index) => {
            const box = document.createElement('div');
            box.className = 'file-box';
        
            const removeBtn = document.createElement('button');
            removeBtn.innerHTML = '&times;';
            removeBtn.className = 'remove-btn';
            removeBtn.onclick = () => {
              selectedFiles.splice(index, 1);
              updateFileInput();
              updateLabel();
              renderPreviews();
            };
        
            if (file.type.startsWith('image/')) {
              const reader = new FileReader();
              reader.onload = e => {
                const img = document.createElement('img');
                img.src = e.target.result;
                box.appendChild(img);
                box.appendChild(removeBtn);
                previewArea.appendChild(box);
              };
              reader.readAsDataURL(file);
            } else {
              const icon = document.createElement('div');
              icon.className = 'file-icon';
              icon.innerHTML = `<i class="fas fa-file-alt"></i><small>${file.name.slice(0, 8)}...</small>`;
              box.appendChild(icon);
              box.appendChild(removeBtn);
              previewArea.appendChild(box);
            }
          });
        }
        
        function deliveryman_validateForm() {
            let deliveryManId = document.forms["deliverymanForm"]["delivery_man_id"].value;
        
            if (!deliveryManId || deliveryManId === "0") {
                Swal.fire({
                    icon: 'error',
                    title: 'Assign Delivery Man',
                    text: 'Please select a Delivery Man before submitting.'
                });
                return false;
            }
            return true;
        }
        </script>
        
        <script>
        document.addEventListener("DOMContentLoaded", function () {
            const form = document.getElementById('order_place');
            if (!form) return;
        
            const submitBtn = form.querySelector('button[type="submit"]');
            form.addEventListener('submit', function () {
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Submitting...';
                }
            });
        });
        </script>

@endpush
